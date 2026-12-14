<?php

namespace App\Http\Controllers;

use App\Services\ProfilePhotoService;
use Symfony\Component\HttpFoundation\Response;

class ProfilePhotoController extends Controller
{
    /**
     * Serve a profile picture stored in the database.
     *
     * The URL is signed and changes whenever a new picture is uploaded,
     * so browsers may cache each picture for a long time.
     */
    public function show(int $photo): Response
    {
        $storedPhoto = ProfilePhotoService::find($photo);

        abort_unless($storedPhoto, 404);

        [$mimeType, $imageData] = $storedPhoto;

        return response($imageData, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($imageData),
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
