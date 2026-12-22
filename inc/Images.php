<?php
declare(strict_types=1);

namespace Acio;

/** Guarda imágenes en uploads/ con un nombre propio, tras comprobar que lo son. */
final class Images
{
    private const int MAX_BYTES = 4 * 1024 * 1024;
    private const array EXTENSIONS = [
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_AVIF => 'avif',
    ];

    /** @return array{image:string,image_width:int,image_height:int} */
    public static function store(string $source, bool $uploaded): array
    {
        if ($uploaded ? !is_uploaded_file($source) : !is_file($source)) {
            throw new \DomainException('No se ha encontrado la imagen.');
        }
        if (filesize($source) > self::MAX_BYTES) {
            throw new \DomainException('La imagen pasa de 4 MB.');
        }
        $info = @getimagesize($source);
        $extension = self::EXTENSIONS[$info[2] ?? 0] ?? null;
        if ($extension === null) {
            throw new \DomainException('La imagen tiene que ser GIF, PNG, JPG, WebP o AVIF.');
        }
        $name = bin2hex(random_bytes(8)) . '.' . $extension;
        $target = UPLOADS . '/' . $name;
        if (!($uploaded ? @move_uploaded_file($source, $target) : @copy($source, $target))) {
            throw new \DomainException('No se ha podido guardar la imagen: revisa los permisos de la carpeta uploads.');
        }
        chmod($target, 0644);
        return ['image' => $name, 'image_width' => $info[0], 'image_height' => $info[1]];
    }

    public static function delete(?string $name): void
    {
        if ($name !== null && $name !== '') {
            @unlink(UPLOADS . '/' . basename($name));
        }
    }
}
