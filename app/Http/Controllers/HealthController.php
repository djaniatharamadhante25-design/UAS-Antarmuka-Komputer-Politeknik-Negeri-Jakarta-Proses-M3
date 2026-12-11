<?php

namespace App\Http\Controllers;

use App\Services\AniListService;
use App\Services\JikanService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Health check — cek PHP, ekstensi cURL, koneksi database aktif (SQLite/MySQL/Cloud DB), dan kedua API eksternal.
 */
final class HealthController extends Controller
{
    public function __invoke(JikanService $api, AniListService $ani): View
    {
        $phpOk = PHP_VERSION;
        $curlOk = extension_loaded('curl');

        $dbOk = false;
        $dbError = '';
        $dbMeta = $this->resolveDatabaseMetadata();
        try {
            DB::select('SELECT 1');
            if (! Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true, '--seed' => true]);
            }
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        $sample = $api->popularAnime(3);
        $apiOk = count($sample) > 0;
        $apiError = $api->lastError();

        $aniSample = $ani->popularAnime(2);
        $aniOk = count($aniSample) > 0;
        $aniError = $ani->lastError();

        return view('health', [
            'phpOk' => $phpOk,
            'curlOk' => $curlOk,
            'dbOk' => $dbOk,
            'dbError' => $dbError,
            'dbDriver' => $dbMeta['driver'],
            'dbTarget' => $dbMeta['target'],
            'dbPersistent' => $dbMeta['persistent'],
            'sample' => $sample,
            'apiOk' => $apiOk,
            'apiError' => $apiError,
            'aniSample' => $aniSample,
            'aniOk' => $aniOk,
            'aniError' => $aniError,
        ]);
    }

    /**
     * Ambil ringkasan driver & target database aktif tanpa membocorkan kredensial.
     *
     * @return array{driver: string, target: string, persistent: bool}
     */
    private function resolveDatabaseMetadata(): array
    {
        $connection = (string) config('database.default', 'unknown');
        $driver = (string) config("database.connections.{$connection}.driver", $connection);
        $url = (string) config("database.connections.{$connection}.url", '');

        if ($driver === 'sqlite') {
            $path = (string) config("database.connections.{$connection}.database", '');
            $normalized = str_replace('\\', '/', $path);
            $isEphemeral = $normalized === ':memory:' || str_starts_with($normalized, '/tmp/');

            return [
                'driver' => $driver,
                'target' => $path !== '' ? $path : '(tidak diketahui)',
                'persistent' => ! $isEphemeral,
            ];
        }

        $host = (string) config("database.connections.{$connection}.host", '');

        if ($url !== '') {
            $parsed = parse_url($url);
            if (is_array($parsed) && ! empty($parsed['host'])) {
                $host = (string) $parsed['host'];
            }
        }

        return [
            'driver' => $driver,
            'target' => $host !== '' ? $host : '(tidak diketahui)',
            'persistent' => true,
        ];
    }
}
