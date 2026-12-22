<?php
declare(strict_types=1);

namespace Acio;

use Pdo\Mysql;

/** All the database access. */
final class Repository
{
    private ?array $categories = null;
    private ?array $settings = null;

    private const array ORDERS = [
        'name' => 'l.subject, l.id',
        'newest' => 'l.opened IS NULL, l.opened DESC, l.id DESC',
        'oldest' => 'l.opened IS NULL, l.opened, l.id',
    ];

    public function __construct(public readonly Mysql $pdo, private readonly string $prefix)
    {
    }

    private function sql(string $sql): string
    {
        return preg_replace('/\{(\w+)\}/', "`{$this->prefix}\$1`", $sql);
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = $this->pdo->prepare($this->sql($sql));
        $statement->execute($params);
        return $statement;
    }

    private function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    // ------------------------------------------------------------ Installation

    public function install(): void
    {
        $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $p = $this->prefix;
        $tables = [
            "CREATE TABLE IF NOT EXISTS {categories} (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                parent_id INT UNSIGNED NULL,
                name VARCHAR(255) NOT NULL,
                CONSTRAINT `{$p}fk_cat_parent` FOREIGN KEY (parent_id) REFERENCES {categories} (id) ON DELETE SET NULL
            ) $options",
            "CREATE TABLE IF NOT EXISTS {listings} (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                subject VARCHAR(255) NOT NULL, -- shown as the name
                title VARCHAR(255) NOT NULL DEFAULT '', -- shown as the subtitle
                type VARCHAR(100) NOT NULL DEFAULT '',
                url VARCHAR(500) NOT NULL DEFAULT '',
                description TEXT NOT NULL,
                image VARCHAR(255) NULL,
                image_width SMALLINT UNSIGNED NULL,
                image_height SMALLINT UNSIGNED NULL,
                status TINYINT UNSIGNED NOT NULL DEFAULT 0,
                opened DATE NULL,
                closed DATE NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY status_opened (status, opened)
            ) $options",
            "CREATE TABLE IF NOT EXISTS {listing_category} (
                listing_id INT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (listing_id, category_id),
                KEY category (category_id),
                CONSTRAINT `{$p}fk_lc_listing` FOREIGN KEY (listing_id) REFERENCES {listings} (id) ON DELETE CASCADE,
                CONSTRAINT `{$p}fk_lc_category` FOREIGN KEY (category_id) REFERENCES {categories} (id) ON DELETE CASCADE
            ) $options",
            "CREATE TABLE IF NOT EXISTS {settings} (
                name VARCHAR(64) NOT NULL PRIMARY KEY,
                value MEDIUMTEXT NOT NULL
            ) $options",
            "CREATE TABLE IF NOT EXISTS {login_attempts} (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                at INT UNSIGNED NOT NULL,
                KEY ip_at (ip, at)
            ) $options",
        ];
        foreach ($tables as $sql) {
            $this->pdo->exec($this->sql($sql));
        }
    }

    public function installed(): bool
    {
        try {
            return $this->setting('admin_hash') !== '';
        } catch (\PDOException $error) {
            if ($error->getCode() === '42S02') { // the table does not exist yet
                return false;
            }
            throw $error;
        }
    }

    // ---------------------------------------------------------------- Settings

    public function setting(string $name, string $default = ''): string
    {
        $this->settings ??= $this->query('SELECT name, value FROM {settings}')->fetchAll(Mysql::FETCH_KEY_PAIR);
        return $this->settings[$name] ?? $default;
    }

    public function saveSettings(array $values): void
    {
        $this->transaction(function () use ($values) {
            foreach ($values as $name => $value) {
                $this->query('DELETE FROM {settings} WHERE name = ?', [$name]);
                $this->query('INSERT INTO {settings} (name, value) VALUES (?, ?)', [$name, $value]);
            }
        });
        $this->settings = null;
    }

    // ------------------------------------------------------------- Categories

    /** All the categories in tree order: id => [id, parent_id, name, depth, path]. */
    public function categories(): array
    {
        if ($this->categories !== null) {
            return $this->categories;
        }
        $children = [];
        foreach ($this->query('SELECT id, parent_id, name FROM {categories} ORDER BY name, id') as $row) {
            $children[(int) $row['parent_id']][] = $row;
        }
        $tree = [];
        $walk = function (int $parent, int $depth, string $path) use (&$walk, &$tree, $children): void {
            foreach ($children[$parent] ?? [] as $row) {
                $full = $path === '' ? $row['name'] : "$path » {$row['name']}";
                $tree[$row['id']] = [...$row, 'depth' => $depth, 'path' => $full];
                $walk($row['id'], $depth + 1, $full);
            }
        };
        $walk(0, 0, '');
        return $this->categories = $tree;
    }

    /** The category and everything below it. */
    public function subtree(int $id): array
    {
        $ids = [$id];
        foreach ($this->categories() as $category) {
            if (in_array($category['parent_id'], $ids, true)) { // parents always come before their children
                $ids[] = $category['id'];
            }
        }
        return $ids;
    }

    public function saveCategory(?int $id, string $name, ?int $parent): int
    {
        if ($id !== null && $parent !== null && in_array($parent, $this->subtree($id), true)) {
            throw new \DomainException('A category cannot be inside itself or one of its subcategories.');
        }
        if ($id === null) {
            $this->query('INSERT INTO {categories} (name, parent_id) VALUES (?, ?)', [$name, $parent]);
            $id = (int) $this->pdo->lastInsertId();
        } else {
            $this->query('UPDATE {categories} SET name = ?, parent_id = ? WHERE id = ?', [$name, $parent, $id]);
        }
        $this->categories = null;
        return $id;
    }

    /** Deletes the category; its subcategories move up one level and the projects are kept. */
    public function deleteCategory(int $id): void
    {
        $parent = $this->categories()[$id]['parent_id'] ?? null;
        $this->transaction(function () use ($id, $parent) {
            $this->query('UPDATE {categories} SET parent_id = ? WHERE parent_id = ?', [$parent, $id]);
            $this->query('DELETE FROM {categories} WHERE id = ?', [$id]);
        });
        $this->categories = null;
    }

    /** Projects per category, subcategories included, counting each one once. */
    public function categoryCounts(array $statuses): array
    {
        $in = implode(',', array_map(fn(Status $s) => $s->value, $statuses)) ?: '-1';
        $listings = [];
        $rows = $this->query("SELECT lc.category_id, lc.listing_id FROM {listing_category} lc
            JOIN {listings} l ON l.id = lc.listing_id WHERE l.status IN ($in)");
        foreach ($rows as $row) {
            $listings[$row['category_id']][$row['listing_id']] = true;
        }
        $counts = [];
        foreach ($this->categories() as $id => $_) {
            $all = [];
            foreach ($this->subtree($id) as $child) {
                $all += $listings[$child] ?? [];
            }
            $counts[$id] = count($all);
        }
        return $counts;
    }

    // ----------------------------------------------------------------- Projects

    /** @param Status[] $statuses */
    public function listings(array $statuses, ?int $category = null, string $search = '', string $order = 'name'): array
    {
        if ($statuses === []) {
            return [];
        }
        $where = ['l.status IN (' . implode(',', array_map(fn(Status $s) => $s->value, $statuses)) . ')'];
        $params = [];
        if ($category !== null) {
            $ids = implode(',', array_map(intval(...), $this->subtree($category)));
            $where[] = "EXISTS (SELECT 1 FROM {listing_category} lc WHERE lc.listing_id = l.id AND lc.category_id IN ($ids))";
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where[] = '(l.subject LIKE ? OR l.title LIKE ? OR l.description LIKE ? OR l.url LIKE ?)';
            $params = [$like, $like, $like, $like];
        }
        $rows = $this->query(
            'SELECT l.* FROM {listings} l WHERE ' . implode(' AND ', $where)
            . ' ORDER BY ' . ($order === 'manual' ? $this->manualOrder() : self::ORDERS[$order] ?? self::ORDERS['name']),
            $params,
        )->fetchAll();
        return $this->withCategories($rows);
    }

    /** The order set by hand is a list of ids; projects that are not in it yet go last. */
    private function manualOrder(): string
    {
        $ids = array_filter(array_map(intval(...), explode(',', $this->setting('manual_order'))));
        if ($ids === []) {
            return 'l.id';
        }
        $field = 'FIELD(l.id, ' . implode(', ', $ids) . ')';
        return "$field = 0, $field, l.id";
    }

    public function listing(int $id): ?array
    {
        $rows = $this->query('SELECT * FROM {listings} WHERE id = ?', [$id])->fetchAll();
        return $this->withCategories($rows)[0] ?? null;
    }

    private function withCategories(array $rows): array
    {
        $links = [];
        if ($rows !== []) {
            $ids = implode(',', array_map(intval(...), array_column($rows, 'id')));
            foreach ($this->query("SELECT listing_id, category_id FROM {listing_category} WHERE listing_id IN ($ids)") as $row) {
                $links[$row['listing_id']][] = $row['category_id'];
            }
        }
        foreach ($rows as &$row) {
            $row['status'] = Status::from($row['status']);
            $row['categories'] = $links[$row['id']] ?? [];
        }
        return $rows;
    }

    private const array FIELDS = ['subject', 'title', 'type', 'url', 'description', 'image', 'image_width',
        'image_height', 'status', 'opened', 'closed'];

    public function saveListing(?int $id, array $data, array $categories): int
    {
        return $this->transaction(function () use ($id, $data, $categories) {
            $values = array_map(fn($field) => $data[$field] ?? null, self::FIELDS);
            if ($id === null) {
                $fields = implode(', ', self::FIELDS);
                $marks = implode(', ', array_fill(0, count(self::FIELDS), '?'));
                $this->query("INSERT INTO {listings} ($fields) VALUES ($marks)", $values);
                $id = (int) $this->pdo->lastInsertId();
            } else {
                $set = implode(' = ?, ', self::FIELDS) . ' = ?';
                $this->query("UPDATE {listings} SET $set WHERE id = ?", [...$values, $id]);
                $this->query('DELETE FROM {listing_category} WHERE listing_id = ?', [$id]);
            }
            $known = $this->categories();
            foreach (array_unique($categories) as $category) {
                if (isset($known[$category])) {
                    $this->query('INSERT INTO {listing_category} (listing_id, category_id) VALUES (?, ?)', [$id, $category]);
                }
            }
            return $id;
        });
    }

    public function deleteListing(int $id): void
    {
        $this->query('DELETE FROM {listings} WHERE id = ?', [$id]);
    }

    /** Number of projects per status: status value => total. */
    public function statusCounts(): array
    {
        $counts = array_fill_keys(array_map(fn(Status $s) => $s->value, Status::cases()), 0);
        $rows = $this->query('SELECT status, COUNT(*) AS total FROM {listings} GROUP BY status');
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // ----------------------------------------------------------------- Login

    public function failedLogins(string $ip): int
    {
        $this->query('DELETE FROM {login_attempts} WHERE at < ?', [time() - 900]);
        return (int) $this->query('SELECT COUNT(*) FROM {login_attempts} WHERE ip = ?', [$ip])->fetchColumn();
    }

    public function logFailedLogin(string $ip): void
    {
        $this->query('INSERT INTO {login_attempts} (ip, at) VALUES (?, ?)', [$ip, time()]);
    }
}
