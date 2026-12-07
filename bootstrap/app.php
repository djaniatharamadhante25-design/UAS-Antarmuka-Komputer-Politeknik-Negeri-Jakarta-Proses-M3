<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (QueryException $e, Request $request) {
            static $migrated = false;
            $msg = $e->getMessage();
            $isMissingTable = str_contains($msg, '42S02')
                || str_contains($msg, '42P01')
                || str_contains($msg, 'no such table')
                || str_contains($msg, "doesn't exist");

            if (! $migrated && $isMissingTable) {
                $migrated = true;
                try {
                    Artisan::call('migrate', ['--force' => true, '--seed' => true]);
                    if ($request->isMethod('GET')) {
                        return redirect()->to($request->fullUrl());
                    }
                } catch (\Throwable) {
                    // Biarkan exception handler standar menangani jika gagal migrasi
                }
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

if (! empty($_ENV['VERCEL']) || ! empty($_SERVER['VERCEL']) || getenv('VERCEL') || ! empty($_ENV['NOW_REGION'])) {
    $storagePath = '/tmp/storage';
    foreach ([
        $storagePath,
        $storagePath.'/framework',
        $storagePath.'/framework/views',
        $storagePath.'/framework/cache',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
    $app->useStoragePath($storagePath);
}

return $app;
