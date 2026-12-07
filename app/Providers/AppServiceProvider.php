<?php

namespace App\Providers;

use App\Models\Pesanan;
use App\Support\Keranjang;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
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
        if (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();
        Carbon::setLocale('id');

        View::composer('layouts.app', fn ($view) => $view->with('jumlahKeranjang', app(Keranjang::class)->jumlah()));
        View::composer('layouts.admin', function ($view) {
            $view->with([
                'idPesananTerakhir' => (int) Pesanan::max('id'),
                'jumlahPesananMenunggu' => Pesanan::where('status', 'menunggu')->count(),
            ]);
        });
    }
}
