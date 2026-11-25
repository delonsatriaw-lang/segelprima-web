<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Railway berada di belakang proxy: percayai header X-Forwarded-* agar URL https & IP klien benar
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'tanpa.admin' => \App\Http\Middleware\TanpaAdmin::class,
            'email.terverifikasi' => \App\Http\Middleware\EmailTerverifikasi::class,
        ]);

        // Tamu diarahkan ke halaman masuk yang sesuai; admin yang nyasar ke halaman klien kembali ke dashboard
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }

            return Auth::guard('admin')->check() ? route('admin.dashboard') : route('login');
        });

        // Pengguna yang sudah login tidak perlu membuka halaman login/registrasi lagi
        $middleware->redirectUsersTo(function () {
            return Auth::guard('admin')->check() ? route('admin.dashboard') : route('beranda');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
