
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
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $pesan = 'Halaman sudah terlalu lama terbuka, jadi belum tersimpan. Cek isiannya lalu kirim sekali lagi.';

            $balik = redirect()->back()->withInput(
                $request->except(['_token', 'password', 'password_confirmation', 'kata_sandi'])
            );

            return auth()->check()
                ? $balik->with('error', $pesan)
                : $balik->withErrors(['sesi' => $pesan]);
        });
    })
    ->create();

if (! file_exists($app->basePath('.env')) && file_exists($app->basePath('env.txt'))) {
    $app->loadEnvironmentFrom('env.txt');
}

return $app;
