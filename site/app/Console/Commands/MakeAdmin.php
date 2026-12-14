<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class MakeAdmin extends Command
{
    protected $signature = 'kasawo:admin {email?} {--name=}';

    protected $description = 'Create a Kasawo Eyaffe admin, or reset an existing admin’s password';

    public function handle(): int
    {
        $email = $this->argument('email') ?: text('Admin email', required: true);
        $name = $this->option('name') ?: ($this->option('no-interaction') ? 'Admin' : null) ?: text('Full name', default: User::where('email', $email)->value('name') ?? '', required: true);
        // On a server with no keyboard (e.g. a Render deploy), take the password from ADMIN_PASSWORD.
        $pass = $this->option('no-interaction') && getenv('ADMIN_PASSWORD')
            ? getenv('ADMIN_PASSWORD')
            : password('Password (min 10 characters)', required: true);

        $v = Validator::make(['email' => $email, 'password' => $pass], ['email' => 'email', 'password' => 'min:10']);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $pass, 'is_admin' => true]);
        $this->info("Admin ready: {$email}. Sign in at ".url('/admin'));

        return self::SUCCESS;
    }
}
