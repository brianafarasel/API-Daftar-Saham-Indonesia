<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class StatistikController extends Controller
{
    /** GET /api/statistik/sektor */
    public function sektor()
    {
        $rows = DB::table('saham')
            ->select('sektor')
            ->selectRaw('COUNT(*) as total_saham')
            ->selectRaw('ROUND(AVG(harga_terakhir), 2) as rata_harga')
            ->selectRaw('SUM(kapitalisasi_pasar) as total_kapitalisasi')
            ->groupBy('sektor')
            ->orderByDesc('total_saham')
            ->get()
            ->map(fn ($r) => [
                'sektor'             => $r->sektor,
                'total_saham'        => (int) $r->total_saham,
                'rata_harga'         => $r->rata_harga !== null ? (float) $r->rata_harga : null,
                'total_kapitalisasi' => (int) $r->total_kapitalisasi,
            ]);

        return response()->json(['data' => $rows]);
    }

    /** GET /api/statistik/tahun : jumlah saham yang dicatatkan per tahun */
    public function tahun()
    {
        $rows = DB::table('saham')
            ->whereNotNull('tahun_pencatatan')
            ->select('tahun_pencatatan')
            ->selectRaw('COUNT(*) as total_saham')
            ->selectRaw('ROUND(AVG(harga_terakhir), 2) as rata_harga')
            ->groupBy('tahun_pencatatan')
            ->orderBy('tahun_pencatatan')
            ->get()
            ->map(fn ($r) => [
                'tahun_pencatatan' => (int) $r->tahun_pencatatan,
                'total_saham'      => (int) $r->total_saham,
                'rata_harga'       => $r->rata_harga !== null ? (float) $r->rata_harga : null,
            ]);

        return response()->json(['data' => $rows]);
    }
}
