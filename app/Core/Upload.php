<?php
namespace App\Core;

final class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const MAX = 5 * 1024 * 1024;

    /** Returns the stored relative path; throws with a readable message on failure. */
    public static function image(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new \RuntimeException('Upload failed. The file may be too large for this server.');
        if ($file['size'] > self::MAX) throw new \RuntimeException('Image must be 5 MB or smaller.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || !getimagesize($file['tmp_name'])) throw new \RuntimeException('Only JPG, PNG, WebP or GIF images are allowed.');
        $name = slugify(pathinfo($file['name'], PATHINFO_FILENAME)) . '-' . bin2hex(random_bytes(4)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], ROOT . '/uploads/' . $name)) throw new \RuntimeException('Could not save the file. Check that uploads/ is writable.');
        Model::of('media')->insert(['path' => 'uploads/' . $name, 'alt' => pathinfo($file['name'], PATHINFO_FILENAME), 'size' => (int)$file['size']]);
        return 'uploads/' . $name;
    }
}
