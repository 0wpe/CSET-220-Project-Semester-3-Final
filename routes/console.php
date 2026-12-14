<?php

use Illuminate\Foundation\Inspiring;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Move profile pictures that were saved as files by the old upload code
 * into the database. Pictures whose files are already gone are cleared
 * so the app shows the person's initials instead of a broken image.
 */
Artisan::command('profile-photos:import', function () {
    $imported = 0;
    $cleared = 0;

    User::whereNotNull('profile_picture')
        ->where('profile_picture', 'not like', 'photo:%')
        ->each(function (User $user) use (&$imported, &$cleared) {
            $reference = ProfilePhotoService::importFromDisk($user->profile_picture);

            if ($reference) {
                $imported++;
            } else {
                $cleared++;
            }

            $user->forceFill(['profile_picture' => $reference])->save();
        });

    $this->info("Imported {$imported} picture(s) into the database; cleared {$cleared} missing picture(s).");
})->purpose('Move profile pictures from storage files into the database');
