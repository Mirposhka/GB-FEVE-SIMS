<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $password = config('app.admin_password');
        if (!$password) {
            throw new RuntimeException('Set ADMIN_PASSWORD in your .env before running the user seeder.');
        }

        User::updateOrCreate([
            'email' => 'admin@mail.com'
        ], [
            'first_name' => 'Admin',
            'last_name' => 'GB',
            'email'=>'admin@mail.com',
            'password' => bcrypt($password)
        ]);
    }
}
