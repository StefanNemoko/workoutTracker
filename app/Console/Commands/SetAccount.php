<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SetAccount extends Command
{
    protected $signature = 'account:set {email : The email address to log in with}';

    protected $description = 'Create the one account, or change its email and password and log out every device';

    public function handle(): int
    {
        $email = $this->argument('email');
        $password = (string) $this->secret('Password');

        $validator = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password) {
            $user = User::query()->first() ?? new User(['name' => 'Owner']);
            $user->email = $email;
            $user->password = $password;
            $user->remember_token = null;
            $user->save();

            DB::table('sessions')->delete();
        });

        $this->info("The account is now {$email}. Every device has been logged out.");

        return self::SUCCESS;
    }
}
