<?php
declare(strict_types=1);

/** Храним только обработанные JPEG с именами, созданными сервером. */
function save_avatar(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Не удалось загрузить фото. Выберите файл до 2 МБ.');
    }
    if (!extension_loaded('gd')) {
        throw new RuntimeException('Загрузка фото недоступна. На сервере требуется расширение GD.');
    }

    $path = $file['tmp_name'];
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new RuntimeException('Выберите изображение JPEG, PNG или WebP.');
    }
    [$width, $height] = $info;
    if ($width * $height > 16000000 || max($width, $height) > 8192) {
        throw new RuntimeException('Уменьшите фото до 16 мегапикселей и 8192 пикселей по каждой стороне.');
    }
    $source = @imagecreatefromstring(file_get_contents($path));
    if (!$source) {
        throw new RuntimeException('Не удалось прочитать изображение. Попробуйте другое фото.');
    }

    $side = min($width, $height);
    $size = min($side, 800);
    $image = imagecreatetruecolor($size, $size);
    imagefill($image, 0, 0, imagecolorallocate($image, 246, 243, 236));
    imagecopyresampled($image, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
        $size, $size, $side, $side);

    $relative = 'assets/img/avatars/' . bin2hex(random_bytes(16)) . '.jpg';
    $target = dirname(__DIR__) . '/' . $relative;
    $dir = dirname($target);
    if ((!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir))
        || !@imagejpeg($image, $target, 88) || !is_file($target) || !filesize($target)) {
        remove_avatar($relative);
        throw new RuntimeException('Не удалось сохранить фото. Проверьте права записи в assets/img/avatars.');
    }
    return $relative;
}

function remove_avatar(?string $path): void
{
    if ($path && preg_match('~^assets/img/avatars/[a-f0-9]{32}\.jpg$~D', $path)) {
        $file = dirname(__DIR__) . '/' . $path;
        if (is_file($file)) {
            unlink($file);
        }
    }
}
