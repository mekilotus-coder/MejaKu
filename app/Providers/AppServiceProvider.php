<?php

namespace App\Providers;

use App\Support\Keranjang;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale('id');

        View::composer('layouts.app', fn ($view) => $view->with('jumlahKeranjang', app(Keranjang::class)->jumlah()));
    }
}
