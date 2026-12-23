<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CatalogueImage
{
    public function store(UploadedFile $file): string
    {
        $raw = $file->get();
        $image = is_string($raw) ? @imagecreatefromstring($raw) : false;
        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'Choose a valid JPEG, PNG or WebP image.']);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1200 / max($width, $height));
        $resized = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height);

        ob_start();
        $success = imagewebp($resized, null, 82);
        $bytes = ob_get_clean();
        unset($image, $resized);
        if (! $success || ! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages(['image' => 'The image could not be prepared.']);
        }

        $path = 'catalogue/'.Str::random(40).'.webp';
        Storage::disk('public_images')->put($path, $bytes);

        return 'images/uploads/'.$path;
    }

    public function delete(?string $path): void
    {
        if ($path && preg_match('~^images/uploads/(catalogue/[a-zA-Z0-9]{40}\.webp)$~', $path, $matches)) {
            Storage::disk('public_images')->delete($matches[1]);
        }
    }
}
