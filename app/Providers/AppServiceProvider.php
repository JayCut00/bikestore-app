<?php

namespace App\Providers;

use App\Notifications\MailFileTransport;
use Illuminate\Foundation\DevCommands;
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
        Mail::extend('file', fn (): MailFileTransport => new MailFileTransport);

        // Runs along with "composer run dev", next to the queue that sends the messages.
        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
