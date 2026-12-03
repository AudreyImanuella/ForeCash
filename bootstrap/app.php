<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di hosting, HTTPS biasanya ditangani proxy/load balancer di depan server.
        // Tanpa ini Laravel mengira request masih http:// dan membuat link/aset yang salah.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 419 "Page Expired" = token keamanan form (CSRF) sudah tidak berlaku, biasanya karena halaman
        // dibiarkan terbuka terlalu lama, sesi habis, atau database di-seed ulang saat masih login.
        // Daripada halaman error, pengguna dikembalikan ke halaman sebelumnya dengan isian tetap terisi.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $pesan = 'Halaman sudah terlalu lama terbuka, jadi belum tersimpan. Cek isiannya lalu kirim sekali lagi.';
            $balik = redirect()->back()->withInput($request->except(['_token', 'password', 'password_confirmation', 'kata_sandi']));

            // halaman masuk/daftar menampilkan $errors, halaman setelah login menampilkan flash 'error'
            return auth()->check() ? $balik->with('error', $pesan) : $balik->withErrors(['sesi' => $pesan]);
        });
    })->create();

// File Manager InfinityFree tidak bisa membuat file bernama ".env".
// Kalau .env tidak ada tapi env.txt ada, konfigurasi dibaca dari env.txt.
// (env.txt tetap tidak bisa dibuka dari browser karena .htaccess mengarahkan semua request ke public/.)
if (! file_exists($app->basePath('.env')) && file_exists($app->basePath('env.txt'))) {
    $app->loadEnvironmentFrom('env.txt');
}

return $app;
