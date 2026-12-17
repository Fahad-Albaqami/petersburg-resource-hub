<?php

declare(strict_types=1);

namespace App\Service;

/** Redraws each upload as a new JPEG, so only picture data is ever saved to the web folder. */
final class ImageStore
{
    private const MAX_BYTES = 4_000_000;
    private const MAX_PIXELS = 25_000_000;
    private const WIDTH = 640;

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @param array<string, mixed>|null $file one entry from $_FILES
     * @return array{?string, ?string} the saved file name and an error message
     */
    public function save(?array $file): array
    {
        $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($status === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        $path = $file['tmp_name'] ?? null;
        if ($status !== UPLOAD_ERR_OK || !is_string($path) || filesize($path) > self::MAX_BYTES) {
            return [null, 'The picture did not upload. Choose one smaller than 4 MB.'];
        }
        $info = @getimagesize($path);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return [null, 'Choose a JPG, PNG or WebP picture.'];
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            return [null, 'That picture has too many pixels. Choose a smaller one.'];
        }
        $source = @imagecreatefromstring((string) file_get_contents($path));
        if ($source === false) {
            return [null, 'That picture could not be read. Try another one.'];
        }

        $width = min(self::WIDTH, imagesx($source));
        $height = max(1, (int) round(imagesy($source) * $width / imagesx($source)));
        $copy = imagecreatetruecolor($width, $height);
        imagefill($copy, 0, 0, (int) imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        $name = bin2hex(random_bytes(16)) . '.jpg';
        if (!@imagejpeg($copy, "$this->directory/$name", 84)) {
            return [null, 'The picture could not be saved on the server.'];
        }

        return [$name, null];
    }

    public function delete(?string $name): void
    {
        if ($name !== null && preg_match('/^[0-9a-f]{32}\.jpg$/', $name) === 1) {
            @unlink("$this->directory/$name");
        }
    }
}
