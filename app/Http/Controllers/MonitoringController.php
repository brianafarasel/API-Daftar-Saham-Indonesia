<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    private const AMBANG_LAMBAT_MS = 500;

    /** GET /api/monitoring/ringkasan : keempat sinyal sekaligus */
    public function ringkasan(Request $request)
    {
        $m = $this->menit($request);

        return response()->json(['data' => [
            'latency'    => $this->hitungLatency($m),
            'traffic'    => $this->hitungTraffic($m),
            'errors'     => $this->hitungErrors($m),
            'saturation' => $this->hitungSaturation($m),
        ]]);
    }

    public function latency(Request $request)
    {
        return response()->json(['data' => $this->hitungLatency($this->menit($request))]);
    }

    public function traffic(Request $request)
    {
        return response()->json(['data' => $this->hitungTraffic($this->menit($request))]);
    }

    public function errors(Request $request)
    {
        return response()->json(['data' => $this->hitungErrors($this->menit($request))]);
    }

    public function saturation(Request $request)
    {
        return response()->json(['data' => $this->hitungSaturation($this->menit($request))]);
    }

    /** GET /api/monitoring/log : log request mentah + filter + paginasi */
    public function log(Request $request)
    {
        $q = DB::table('api_logs');

        if ($request->filled('method')) {
            $q->where('method', strtoupper($request->query('method')));
        }
        if ($request->filled('status')) {
            $q->where('status_code', (int) $request->query('status'));
        }
        if ($request->filled('endpoint')) {
            $q->where('endpoint', 'like', '%' . $request->query('endpoint') . '%');
        }
        if ($request->filled('min_latency')) {
            $q->where('latency_ms', '>=', (float) $request->query('min_latency'));
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        return response()->json($q->orderByDesc('id')->paginate($perPage));
    }

    // LATENCY

    private function hitungLatency(int $m): array
    {
        $nilai = $this->dasar($m)->orderBy('latency_ms')->pluck('latency_ms')
            ->map(fn ($v) => (float) $v)->values()->all();
        $n = count($nilai);

        $perEndpoint = $this->dasar($m)
            ->select('method', 'endpoint')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('ROUND(AVG(latency_ms), 2) as rata_rata_ms')
            ->selectRaw('MAX(latency_ms) as maks_ms')
            ->groupBy('method', 'endpoint')
            ->orderByDesc('rata_rata_ms')
            ->limit(10)->get()
            ->map(fn ($r) => [
                'method'       => $r->method,
                'endpoint'     => $r->endpoint,
                'total'        => (int) $r->total,
                'rata_rata_ms' => (float) $r->rata_rata_ms,
                'maks_ms'      => (float) $r->maks_ms,
            ]);

        return [
            'periode_menit'    => $m,
            'jumlah_sampel'    => $n,
            'rata_rata_ms'     => $n ? round(array_sum($nilai) / $n, 2) : null,
            'min_ms'           => $n ? $nilai[0] : null,
            'maks_ms'          => $n ? $nilai[$n - 1] : null,
            'p50_ms'           => $this->persentil($nilai, 50),
            'p95_ms'           => $this->persentil($nilai, 95),
            'p99_ms'           => $this->persentil($nilai, 99),
            'ambang_lambat_ms' => self::AMBANG_LAMBAT_MS,
            'jumlah_lambat'    => count(array_filter($nilai, fn ($v) => $v > self::AMBANG_LAMBAT_MS)),
            'per_endpoint'     => $perEndpoint,
        ];
    }

// TRAFFIC

    private function hitungTraffic(int $m): array
    {
        $total = $this->dasar($m)->count();

        $perMethod = $this->dasar($m)->select('method')
            ->selectRaw('COUNT(*) as total')->groupBy('method')
            ->pluck('total', 'method')->map(fn ($v) => (int) $v);

        $teratas = $this->dasar($m)->select('method', 'endpoint')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('method', 'endpoint')
            ->orderByDesc('total')->limit(10)->get()
            ->map(fn ($r) => [
                'method'   => $r->method,
                'endpoint' => $r->endpoint,
                'total'    => (int) $r->total,
            ]);

        $format = $m <= 180 ? '%Y-%m-%d %H:%i' : '%Y-%m-%d %H:00';
        $deret = $this->dasar($m)
            ->selectRaw("DATE_FORMAT(created_at, '$format') as waktu")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('waktu')->orderBy('waktu')->get()
            ->map(fn ($r) => ['waktu' => $r->waktu, 'total' => (int) $r->total]);

        return [
            'periode_menit'       => $m,
            'total_request'       => $total,
            'rata_rata_per_menit' => round($total / $m, 2),
            'per_method'          => $perMethod,
            'endpoint_teratas'    => $teratas,
            'deret_waktu'         => $deret,
        ];
    }


    // ERRORS

    private function hitungErrors(int $m): array
    {
        $total = $this->dasar($m)->count();
        $e4xx  = $this->dasar($m)->whereBetween('status_code', [400, 499])->count();
        $e5xx  = $this->dasar($m)->where('status_code', '>=', 500)->count();

        $perStatus = $this->dasar($m)->select('status_code')
            ->selectRaw('COUNT(*) as total')->groupBy('status_code')
            ->orderBy('status_code')->pluck('total', 'status_code')
            ->map(fn ($v) => (int) $v);

        $bermasalah = $this->dasar($m)->where('status_code', '>=', 400)
            ->select('method', 'endpoint', 'status_code')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('method', 'endpoint', 'status_code')
            ->orderByDesc('total')->limit(10)->get()
            ->map(fn ($r) => [
                'method'      => $r->method,
                'endpoint'    => $r->endpoint,
                'status_code' => (int) $r->status_code,
                'total'       => (int) $r->total,
            ]);

        $terbaru = $this->dasar($m)->where('status_code', '>=', 400)
            ->orderByDesc('id')->limit(20)
            ->get(['id', 'method', 'path', 'status_code', 'latency_ms', 'pesan_error', 'created_at']);

        return [
            'periode_menit'           => $m,
            'total_request'           => $total,
            'total_error'             => $e4xx + $e5xx,
            'error_4xx'               => $e4xx,
            'error_5xx'               => $e5xx,
            'error_rate_persen'       => $total ? round(($e4xx + $e5xx) / $total * 100, 2) : 0,
            'server_error_rate_persen' => $total ? round($e5xx / $total * 100, 2) : 0,
            'per_status'              => $perStatus,
            'endpoint_bermasalah'     => $bermasalah,
            'terbaru'                 => $terbaru,
        ];
    }

    // SATURATION

    private function hitungSaturation(int $m): array
    {
        $persen = [];

        // Memori proses PHP saat ini
        $limit = $this->bytes((string) ini_get('memory_limit'));
        $peak  = memory_get_peak_usage(true);
        $memPersen = $limit ? round($peak / $limit * 100, 2) : null;
        if ($memPersen !== null) $persen[] = $memPersen;

        // Koneksi database MySQL
        $db = null;
        try {
            $aktif = (int) DB::selectOne("SHOW STATUS LIKE 'Threads_connected'")->Value;
            $maks  = (int) DB::selectOne("SHOW VARIABLES LIKE 'max_connections'")->Value;
            $db = [
                'koneksi_aktif' => $aktif,
                'koneksi_maks'  => $maks,
                'persen'        => $maks ? round($aktif / $maks * 100, 2) : null,
            ];
            if ($db['persen'] !== null) $persen[] = $db['persen'];
        } catch (\Throwable $e) {
            $db = ['keterangan' => 'Tidak dapat membaca status MySQL'];
        }

        // Disk
        $total = @disk_total_space(base_path());
        $bebas = @disk_free_space(base_path());
        $disk = null;
        if ($total && $bebas !== false) {
            $pakai = round(($total - $bebas) / $total * 100, 2);
            $disk = [
                'total_gb'   => round($total / 1073741824, 2),
                'bebas_gb'   => round($bebas / 1073741824, 2),
                'terpakai_persen' => $pakai,
            ];
            $persen[] = $pakai;
        }

        // Beban CPU (hanya tersedia di Linux/macOS)
        $cpu = function_exists('sys_getloadavg')
            ? array_map(fn ($v) => round($v, 2), sys_getloadavg())
            : null;

        // Riwayat pemakaian memori per request dari log
        $riw = $this->dasar($m)
            ->selectRaw('ROUND(AVG(memory_mb), 2) as rata_mb')
            ->selectRaw('MAX(memory_mb) as maks_mb')
            ->selectRaw('ROUND(AVG(memory_percent), 2) as rata_persen')
            ->selectRaw('MAX(memory_percent) as maks_persen')
            ->first();

        $tertinggi = $persen ? max($persen) : 0;
        $status = $tertinggi >= 90 ? 'kritis' : ($tertinggi >= 70 ? 'waspada' : 'aman');

        return [
            'periode_menit'   => $m,
            'status'          => $status,
            'persen_tertinggi' => $tertinggi,
            'memori' => [
                'terpakai_mb'  => round($peak / 1048576, 2),
                'batas_mb'     => $limit ? round($limit / 1048576, 2) : null,
                'persen'       => $memPersen,
            ],
            'database'        => $db,
            'disk'            => $disk,
            'cpu_load_avg'    => $cpu,
            'riwayat_memori_request' => [
                'rata_rata_mb'     => $riw && $riw->rata_mb !== null ? (float) $riw->rata_mb : null,
                'maks_mb'          => $riw && $riw->maks_mb !== null ? (float) $riw->maks_mb : null,
                'rata_rata_persen' => $riw && $riw->rata_persen !== null ? (float) $riw->rata_persen : null,
                'maks_persen'      => $riw && $riw->maks_persen !== null ? (float) $riw->maks_persen : null,
            ],
        ];
    }

    // Helper
  
    private function menit(Request $request): int
    {
        return max(1, min((int) $request->query('menit', 60), 10080));
    }

    private function dasar(int $menit)
    {
        return DB::table('api_logs')->where('created_at', '>=', now()->subMinutes($menit));
    }

    private function persentil(array $terurut, float $p): ?float
    {
        $n = count($terurut);
        if ($n === 0) {
            return null;
        }
        $idx = max(0, (int) ceil($p / 100 * $n) - 1);
        return round($terurut[$idx], 2);
    }

    private function bytes(string $v): ?int
    {
        $v = trim($v);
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
