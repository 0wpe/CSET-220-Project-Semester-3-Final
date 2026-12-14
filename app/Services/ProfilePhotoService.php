<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Stores profile pictures in the database instead of on the server's disk.
 *
 * Hosts such as EthioDeploy rebuild the application's files on every deploy,
 * which wiped uploaded pictures while the database still pointed at them.
 * The database survives redeploys, so pictures are kept there.
 *
 * users.profile_picture holds a reference like "photo:12" for pictures in
 * the profile_photos table. Older values that are plain file paths
 * (profile-pictures/abc.jpg) are still shown while the file exists.
 */
class ProfilePhotoService
{
    private const REFERENCE_PREFIX = 'photo:';

    /** Longest side of a stored picture, in pixels. */
    private const MAX_DIMENSION = 512;

    /**
     * Save an uploaded picture and return the reference to store on the user.
     */
    public static function store(?UploadedFile $file): ?string
    {
        if (!$file) {
            return null;
        }

        [$mimeType, $imageData] = self::prepareImage($file);

        $photoId = DB::table('profile_photos')->insertGetId([
            'mime_type' => $mimeType,
            'image_data' => base64_encode($imageData),
            'created_at' => now(),
        ], 'photo_id');

        return self::REFERENCE_PREFIX . $photoId;
    }

    /**
     * Delete a stored picture, whether it lives in the database or on disk.
     */
    public static function delete(?string $reference): void
    {
        if (!$reference) {
            return;
        }

        if ($photoId = self::photoId($reference)) {
            DB::table('profile_photos')->where('photo_id', $photoId)->delete();

            return;
        }

        Storage::disk('public')->delete($reference);
    }

    /**
     * The URL to show a picture, or null when there is no picture to show.
     */
    public static function url(?string $reference): ?string
    {
        if (!$reference) {
            return null;
        }

        if ($photoId = self::photoId($reference)) {
            // A relative signed URL keeps working behind proxies and cannot be
            // guessed, so pictures are not exposed by counting through IDs.
            return URL::signedRoute('profile-photos.show', ['photo' => $photoId], null, false);
        }

        // Older pictures saved as files: only show them while the file exists.
        return Storage::disk('public')->exists($reference)
            ? asset('storage/' . $reference)
            : null;
    }

    /**
     * Load a stored picture as [mime type, binary data], or null if missing.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function find(int $photoId): ?array
    {
        $photo = DB::table('profile_photos')->where('photo_id', $photoId)->first();

        if (!$photo) {
            return null;
        }

        return [$photo->mime_type, base64_decode($photo->image_data)];
    }

    /**
     * Copy a picture saved on disk by the old upload code into the database.
     * Returns the new reference, or null if the file no longer exists.
     */
    public static function importFromDisk(string $path): ?string
    {
        $disk = Storage::disk('public');

        if (!$disk->exists($path)) {
            return null;
        }

        $file = new UploadedFile($disk->path($path), basename($path), $disk->mimeType($path), null, true);

        return self::store($file);
    }

    private static function photoId(string $reference): ?int
    {
        if (!Str::startsWith($reference, self::REFERENCE_PREFIX)) {
            return null;
        }

        $photoId = (int) Str::after($reference, self::REFERENCE_PREFIX);

        return $photoId > 0 ? $photoId : null;
    }

    /**
     * Shrink the picture to a profile-sized JPEG when GD is available, so
     * rows stay small. Without GD the original upload is stored unchanged.
     *
     * @return array{0: string, 1: string}
     */
    private static function prepareImage(UploadedFile $file): array
    {
        $original = (string) file_get_contents($file->getRealPath());
        $originalMime = $file->getMimeType() ?: 'image/jpeg';

        if (!function_exists('imagecreatefromstring')) {
            return [$originalMime, $original];
        }

        $source = @imagecreatefromstring($original);

        if ($source === false) {
            return [$originalMime, $original];
        }

        $source = self::applyExifOrientation($source, $file);

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        // JPEG has no transparency, so transparent areas become white.
        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($resized, null, 85);
        $jpeg = (string) ob_get_clean();

        return ['image/jpeg', $jpeg];
    }

    /**
     * Phone photos are often stored sideways with a rotation flag; apply it.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function applyExifOrientation($image, UploadedFile $file)
    {
        if (!function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $orientation = $exif['Orientation'] ?? 1;

        $rotated = match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated ?: $image;
    }
}
