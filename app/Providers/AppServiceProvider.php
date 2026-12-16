<?php

namespace App\Providers;

use App\Notifications\MailFileTransport;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // migrate:fresh and the like would wipe the shop's data and log everyone out.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Mail::extend('file', fn (): MailFileTransport => new MailFileTransport);

        // Runs along with "composer run dev", next to the queue that sends the messages.
        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
