<?php

use Illuminate\Support\Facades\Storage;

function store_currency_label(): string
{
    return config('store.currency', 'EGP');
}
function storage_image(?string $path): string
{
    return $path ? Storage::disk('public')->url($path) : '';
}

/**
 * Public URL of a light WebP copy of a public-disk image (longest side ≤ $max px), for the 3D showroom.
 * The copy lives at thumbs/{max}/{path}.webp and is (re)made when missing or older than the original.
 * Falls back to the original image when no image library can make it.
 */
function showroom_image(?string $path, int $max = 1024): ?string
{
    if (! $path) {
        return null;
    }
    $disk = Storage::disk('public');
    $thumb = 'thumbs/'.$max.'/'.preg_replace('/\.[^.\/]+$/', '', $path).'.webp';
    if (! $disk->exists($path)) {
        return $disk->exists($thumb) ? $disk->url($thumb) : $disk->url($path);
    }
    if ($disk->exists($thumb) && $disk->lastModified($thumb) >= $disk->lastModified($path)) {
        return $disk->url($thumb);
    }

    return make_showroom_image($disk->path($path), $disk->path($thumb), $max) ? $disk->url($thumb) : $disk->url($path);
}

/** Writes a WebP copy of $source to $target, scaled so its longest side is at most $max px. Keeps transparency. */
function make_showroom_image(string $source, string $target, int $max): bool
{
    try {
        @mkdir(dirname($target), 0755, true);
        if (function_exists('imagewebp') && ($data = @file_get_contents($source)) !== false && ($img = @imagecreatefromstring($data))) {
            $w = imagesx($img);
            $h = imagesy($img);
            $scale = min(1, $max / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $out = imagecreatetruecolor($nw, $nh);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $ok = imagewebp($out, $target, 82);
            imagedestroy($img);
            imagedestroy($out);

            return $ok;
        }
        if (class_exists(\Imagick::class)) {
            $im = new \Imagick($source);
            $im->thumbnailImage($max, $max, true);
            $im->setImageFormat('webp');
            $im->setImageCompressionQuality(82);
            $ok = $im->writeImage($target);
            $im->clear();

            return $ok;
        }
    } catch (\Throwable) {
        @unlink($target);
    }

    return false;
}

/** Storefront copy: the English or Arabic text for the current page language. */
if (! function_exists('tr')) {
    function tr(string $en, string $ar): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}

/** Storefront price: 1,234 or 1,234.5 (no trailing zeros). */
if (! function_exists('store_money')) {
    function store_money(float|int|string|null $value): string
    {
        $value = (float) $value;

        return number_format($value, fmod($value, 1.0) == 0.0 ? 0 : 2);
    }
}
