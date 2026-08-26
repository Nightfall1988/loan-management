<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create
                            {email : The user email address}
                            {password : The plain-text password to hash}
                            {--name=Test User : The user display name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or update a user with a hashed password';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $this->option('name'),
                'password' => Hash::make($this->argument('password')),
            ],
        );

        $this->info("User {$user->email} is ready.");

        return self::SUCCESS;
    }
}
