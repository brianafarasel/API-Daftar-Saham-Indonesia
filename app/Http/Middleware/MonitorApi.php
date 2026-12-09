<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;


class MonitorApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->harusDicatat($request)) {
            $mulai = (float) ($request->server('REQUEST_TIME_FLOAT') ?: microtime(true));
            $ms = round((microtime(true) - $mulai) * 1000, 2);

            $request->attributes->set('monitor_latency_ms', $ms);
            $request->attributes->set('monitor_memory', memory_get_peak_usage(false));

            $response->headers->set('X-Response-Time', $ms . 'ms');
        }

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->attributes->has('monitor_latency_ms')) {
            return;
        }

        try {
            $status   = $response->getStatusCode();
            $memBytes = (int) $request->attributes->get('monitor_memory', 0);
            $limit    = $this->batasMemori();

            $pesan = null;
            if ($status >= 400 && $response instanceof JsonResponse) {
                $isi   = json_decode($response->getContent(), true);
                $pesan = $isi['detail'] ?? $isi['message'] ?? null;
                if ($pesan !== null) {
                    $pesan = mb_substr((string) $pesan, 0, 500);
                }
            }

            $userId = null;
            if ($request->bearerToken()) {
                $userId = $request->user('sanctum')?->id;
            }

            $catatan = [
                'method'         => $request->method(),
                'endpoint'       => $request->route()?->uri() ?? $request->path(),
                'path'           => $request->path(),
                'status_code'    => $status,
                'latency_ms'     => $request->attributes->get('monitor_latency_ms'),
                'memory_mb'      => round($memBytes / 1048576, 2),
                'memory_percent' => $limit ? round($memBytes / $limit * 100, 2) : null,
                'user_id'        => $userId,
                'ip'             => $request->ip(),
                'user_agent'     => mb_substr((string) $request->userAgent(), 0, 255),
                'pesan_error'    => $pesan,
            ];

            DB::table('api_logs')->insert($catatan + ['created_at' => now()]);

            // Logging ke berkas: info (2xx/3xx), warning (4xx), error (5xx)
            $level = $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info');
            Log::build([
                'driver' => 'daily',
                'path'   => storage_path('logs/monitoring.log'),
                'days'   => 14,
            ])->log($level, 'api_request', $catatan);
        } catch (\Throwable $e) {
            // Monitoring tidak boleh sampai mengganggu API.
        }
    }

    private function harusDicatat(Request $request): bool
    {
        return $request->is('api', 'api/*')
            && ! $request->is('api/monitoring', 'api/monitoring/*'); // endpoint monitoring tidak ikut dihitung
    }

    private function batasMemori(): ?int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '' || $v === '-1') {
            return null;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g'     => $n * 1024 ** 3,
            'm'     => $n * 1024 ** 2,
            'k'     => $n * 1024,
            default => $n,
        };
    }
}
