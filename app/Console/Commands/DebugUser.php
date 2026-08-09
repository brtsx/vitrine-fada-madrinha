<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:debug-user')]
#[Description('Command description')]
class DebugUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        public function handle()
{
    $user = \App\Models\User::first();

    dd(
        \Illuminate\Support\Facades\Hash::check(
            'Admin@123456',
            $user->password
        )
    );
}
}
