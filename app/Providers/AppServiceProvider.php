<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use PDO;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PDO::class, fn () => DB::connection()->getPdo());
    }

    public function boot(): void
    {
        //
    }
}