<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/admin.php'],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Database baru diimpor tapi belum dimigrasi: semua halaman ke /impor-berhasil (lihat App\Support\PenandaImpor).
        $middleware->web(prepend: [
            \App\Http\Middleware\TahanSetelahImpor::class,
        ]);

        $middleware->web(append: [
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Panel admin: routes/admin.php, lihat App\Admin\Panel.
        $middleware->alias(['panel' => \App\Http\Middleware\PanelAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
