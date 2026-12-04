<?php

namespace App\Providers;

use App\Models\Penarikan;
use App\Services\AccountDirectory;
use App\Services\EloquentAccountDirectory;
use App\Services\LogOtpSender;
use App\Services\NullOtpSender;
use App\Services\OtpSender;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AccountDirectory::class, EloquentAccountDirectory::class);

        $this->app->bind(OtpSender::class, function () {
            $driver = config('metanoia.otp.driver');

            return match ($driver) {
                'log' => new LogOtpSender,
                'null' => new NullOtpSender,
                default => throw new InvalidArgumentException("Driver OTP [{$driver}] tidak didukung."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.locale') === 'en' || ! $this->app->isLocale('id')) {
            $this->app->setLocale('id');
        }

        View::composer('ketua.*', function ($view) {
            $view->with('jumlahPengajuanMenunggu', Penarikan::where('status', 'menunggu')->count());
        });

        View::composer(['ketua.*', 'bendahara.*', 'dashboard.*'], function ($view) {
            $petugas = Auth::guard('petugas')->user();
            $seed = (string) ($petugas?->id ?? 'petugas');
            $foto = $petugas?->foto
                ? asset('storage/' . $petugas->foto)
                : 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($seed) . '&backgroundColor=1f2937';

            $view->with([
                'namaPetugas' => $petugas?->nama ?? '',
                'jabatanPetugas' => $petugas?->jabatan ? ucfirst($petugas->jabatan) : '',
                'fotoPetugas' => $foto,
            ]);
        });
    }
}
