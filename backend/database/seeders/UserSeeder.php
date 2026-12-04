<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mediaDisk = config('filesystems.media_disk');
        Storage::disk($mediaDisk)->makeDirectory('user-images');
        $imageSource = database_path('seeders/img/apple-touch-icon.png');
        $userImage = null;

        if (File::exists($imageSource)) {
            $userImage = 'user-images/seeded-user.png';
            Storage::disk($mediaDisk)->put($userImage, File::get($imageSource));
        }

        $users = [
            [
                'name' => 'ADMIN(Superuser)',
                'email' => 'admintc@talanta.com',
                'password' => 'tcAdmin@shon123',
                'user_image' => $userImage,
                'is_active' => '1',
                'role_name' => 'ADMINISTRATOR',
                'email_verified_at' => now(),
            ],

            [
                'name' => 'ADMIN(Staff)',
                'email' => 'adminStafftc@talanta.com',
                'password' => 'tcStaff@shon123',
                'user_image' => $userImage,
                'is_active' => '1',
                'role_name' => 'STAFF',
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $userData) {
            $role = Role::where('name', $userData['role_name'])->first();

            if ($role) {
                unset($userData['role_name']);
                $userData['role_id'] = $role->id;
                User::firstOrCreate(['email' => $userData['email']], $userData);
            }
        }
    }
}
