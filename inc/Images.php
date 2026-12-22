<?php
declare(strict_types=1);

namespace Acio;

/** Stores images in uploads/ under a new name, after checking that they really are images. */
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
            throw new \DomainException('The image could not be found.');
        }
        if (filesize($source) > self::MAX_BYTES) {
            throw new \DomainException('The image is larger than 4 MB.');
        }
        $info = @getimagesize($source);
        $extension = self::EXTENSIONS[$info[2] ?? 0] ?? null;
        if ($extension === null) {
            throw new \DomainException('The image has to be a GIF, PNG, JPG, WebP or AVIF.');
        }
        $name = bin2hex(random_bytes(8)) . '.' . $extension;
        $folder = uploads_path();
        // A folder outside Acio gets the same protection as the original one.
        if (is_dir($folder) && !is_file("$folder/.htaccess")) {
            @copy(ROOT . '/uploads/.htaccess', "$folder/.htaccess");
        }
        $target = "$folder/$name";
        if (!($uploaded ? @move_uploaded_file($source, $target) : @copy($source, $target))) {
            throw new \DomainException('The image could not be saved: check the permissions of the images folder.');
        }
        chmod($target, 0644);
        return ['image' => $name, 'image_width' => $info[0], 'image_height' => $info[1]];
    }

    public static function delete(?string $name): void
    {
        if ($name !== null && $name !== '') {
            @unlink(uploads_path() . '/' . basename($name));
        }
    }
}
