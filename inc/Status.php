<?php
declare(strict_types=1);

namespace Acio;

/** Estado de un proyecto; el número es el que se guarda en la base de datos. */
enum Status: int
{
    case Pending = 0;
    case Upcoming = 1;
    case Current = 2;
    case Closed = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Upcoming => 'Próximo',
            self::Current => 'Activo',
            self::Closed => 'Cerrado',
        };
    }

    public function plural(): string
    {
        return match ($this) {
            self::Pending => 'Pendientes',
            self::Upcoming => 'Próximos',
            self::Current => 'Activos',
            self::Closed => 'Cerrados',
        };
    }

    /** Nombre corto para las direcciones, las clases CSS y los shortcodes. */
    public function slug(): string
    {
        return match ($this) {
            self::Pending => 'pendiente',
            self::Upcoming => 'proximo',
            self::Current => 'activo',
            self::Closed => 'cerrado',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        return array_find(self::cases(), fn(self $s) => $s->slug() === $slug);
    }

    /** Los pendientes solo se ven en el panel. */
    public static function visible(): array
    {
        return [self::Current, self::Upcoming, self::Closed];
    }
}
