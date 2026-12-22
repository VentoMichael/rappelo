<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shrinks the photos clients send from their phone and strips their metadata
 * (including GPS position) by re-encoding them as JPEG. Formats GD cannot
 * read, such as HEIC, are stored as they are. Most photos arrive already
 * reduced by the form itself.
 */
class PhotoOptimizer
{
    public const MAX_EDGE = 1600;

    public const QUALITY = 82;

    /** Above this, decoding would need too much memory: the file is kept as is. */
    public const MAX_PIXELS = 40_000_000;

    /**
     * @return array{path: string, size: int}
     */
    public function store(UploadedFile $photo, string $directory, string $disk = 'local'): array
    {
        $image = $this->load($photo);

        if ($image === null) {
            $path = (string) $photo->store($directory, $disk);

            return ['path' => $path, 'size' => (int) $photo->getSize()];
        }

        $image = $this->resize($this->orient($image, $photo), self::MAX_EDGE);

        ob_start();
        imagejpeg($image, null, self::QUALITY);
        $contents = (string) ob_get_clean();

        $path = $directory.'/'.Str::random(40).'.jpg';
        Storage::disk($disk)->put($path, $contents);

        return ['path' => $path, 'size' => strlen($contents)];
    }

    private function load(UploadedFile $photo): ?GdImage
    {
        $info = @getimagesize($photo->getRealPath());

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }

        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($photo->getRealPath()));

        if ($image === false) {
            return null;
        }

        return $this->flattenOnWhite($image);
    }

    /**
     * Phones store photos sideways and record the rotation in EXIF; apply it,
     * since the EXIF data is dropped on re-encoding.
     */
    private function orient(GdImage $image, UploadedFile $photo): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($photo->getRealPath());
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated === false ? $image : $rotated;
    }

    private function resize(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxEdge) {
            return $image;
        }

        $ratio = $maxEdge / max($width, $height);
        $resized = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC);

        return $resized === false ? $image : $resized;
    }

    private function flattenOnWhite(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $canvas = imagecreatetruecolor($width, $height);

        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }
}
