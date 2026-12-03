<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('inventory:token {email : Email of the user the token belongs to}')]
#[Description('Issue a new API token for a user (shown once, only its hash is stored)')]
class IssueApiTokenCommand extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user with that email.');

            return self::FAILURE;
        }

        $token = Str::random(48);
        $user->forceFill(['api_token_hash' => hash('sha256', $token)])->save();

        $this->line($token);

        return self::SUCCESS;
    }
}
