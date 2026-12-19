<?php
namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        setlocale(LC_TIME, config('app.locale'));

        \Carbon\Carbon::setLocale('fr');

        Paginator::useBootstrap(5);
    }
}
