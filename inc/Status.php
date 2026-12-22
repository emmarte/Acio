<?php
declare(strict_types=1);

namespace Acio;

/** Status of a project; the number is what the database stores. */
enum Status: int
{
    case Pending = 0;
    case Upcoming = 1;
    case Current = 2;
    case Closed = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Upcoming => 'Upcoming',
            self::Current => 'Active',
            self::Closed => 'Closed',
        };
    }

    /** Short name for URLs, CSS classes and shortcodes. */
    public function slug(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Upcoming => 'upcoming',
            self::Current => 'active',
            self::Closed => 'closed',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        return array_find(self::cases(), fn(self $s) => $s->slug() === $slug);
    }

    /** Pending projects are only visible in the admin panel. */
    public static function visible(): array
    {
        return [self::Current, self::Upcoming, self::Closed];
    }
}
