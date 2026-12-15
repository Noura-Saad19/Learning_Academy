<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * The dashboard account created by this seeder. Change the password before
     * putting the site anywhere public.
     */
    public const EMAIL = 'admin@learningacademy.test';

    public const PASSWORD = 'DemoAcademy-2026!';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // firstOrCreate on the email, so seeding twice cannot add a second
        // dashboard account, and a password changed since the first seed is
        // left alone.
        Admin::firstOrCreate(
            ['email' => self::EMAIL],
            ['username' => 'Admin', 'password' => Hash::make(self::PASSWORD)]
        );
    }
}
