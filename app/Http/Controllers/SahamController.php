<?php

namespace App\Http\Controllers;

use App\Models\Saham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SahamController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Saham::query();

        if ($request->filled('sektor')) {
            $query->where('sektor', $request->query('sektor'));
        }
        if ($request->filled('papan')) {
            $query->where('papan_pencatatan', $request->query('papan'));
        }
        if ($request->filled('min_harga')) {
            $query->where('harga_terakhir', '>=', $request->query('min_harga'));
        }
        if ($request->filled('max_harga')) {
            $query->where('harga_terakhir', '<=', $request->query('max_harga'));
        }
        if ($request->filled('tahun')) {
            $query->where('tahun_pencatatan', $request->query('tahun'));
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        return response()->json($query->orderBy('kode')->paginate($perPage));
    }

   
    public function cari(Request $request)
    {
        $kata = trim((string) $request->query('q', ''));

        if ($kata === '') {
            return response()->json([
                'detail' => 'Validasi gagal',
                'errors' => ['q' => ['Parameter q wajib diisi']],
            ], 422);
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $hasil = Saham::where('nama', 'like', '%' . $kata . '%')
            ->orWhere('kode', 'like', '%' . $kata . '%')
            ->orderBy('kode')
            ->paginate($perPage);

        return response()->json($hasil);
    }

    
    public function teratas(Request $request)
    {
        $limit = max(1, min((int) $request->query('limit', 10), 100));

        $query = Saham::whereNotNull('kapitalisasi_pasar');
        if ($request->filled('sektor')) {
            $query->where('sektor', $request->query('sektor'));
        }

        $data = $query->orderByDesc('kapitalisasi_pasar')->limit($limit)->get();

        return response()->json(['data' => $data]);
    }

  
    public function show($kode)
    {
        $saham = Saham::find(strtoupper($kode));

        if (! $saham) {
            return response()->json([
                'detail' => "Saham dengan kode $kode tidak ditemukan",
            ], 404);
        }

        return response()->json($saham);
    }


    public function store(Request $request)
    {
        $request->merge(['kode' => strtoupper((string) $request->input('kode'))]);

        $validator = Validator::make($request->all(), [
            'kode'               => 'required|alpha_num|max:10|unique:saham,kode',
            'nama'               => 'required|string|max:255',
            'sektor'             => 'required|string|max:100',
            'papan_pencatatan'   => 'required|in:Utama,Pengembangan,Akselerasi',
            'jumlah_saham'       => 'required|integer|min:1',
            'harga_terakhir'     => 'nullable|numeric|min:0',
            'tanggal_pencatatan' => 'nullable|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'detail' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $data['tahun_pencatatan'] = isset($data['tanggal_pencatatan'])
            ? (int) substr($data['tanggal_pencatatan'], 0, 4)
            : null;

        // kapitalisasi pasar = jumlah saham x harga terakhir
        $harga = $data['harga_terakhir'] ?? null;
        $data['kapitalisasi_pasar'] = $harga !== null
            ? (int) round($data['jumlah_saham'] * $harga)
            : null;
        $data['terakhir_diperbarui'] = now()->toDateString();

        $saham = Saham::create($data);

        return response()->json($saham->fresh(), 201);
    }

    
    public function update(Request $request, $kode)
    {
        $saham = Saham::find(strtoupper($kode));

        if (! $saham) {
            return response()->json([
                'detail' => "Saham dengan kode $kode tidak ditemukan",
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'               => 'sometimes|required|string|max:255',
            'sektor'             => 'sometimes|required|string|max:100',
            'papan_pencatatan'   => 'sometimes|required|in:Utama,Pengembangan,Akselerasi',
            'jumlah_saham'       => 'sometimes|required|integer|min:1',
            'harga_terakhir'     => 'sometimes|required|numeric|min:0',
            'tanggal_pencatatan' => 'sometimes|nullable|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'detail' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if (array_key_exists('tanggal_pencatatan', $data)) {
            $data['tahun_pencatatan'] = $data['tanggal_pencatatan']
                ? (int) substr($data['tanggal_pencatatan'], 0, 4)
                : null;
        }

        if (isset($data['jumlah_saham']) || isset($data['harga_terakhir'])) {
            $jumlah = $data['jumlah_saham'] ?? $saham->jumlah_saham;
            $harga  = $data['harga_terakhir'] ?? $saham->harga_terakhir;

            $data['kapitalisasi_pasar'] = $harga !== null
                ? (int) round($jumlah * $harga)
                : null;
            $data['terakhir_diperbarui'] = now()->toDateString();
        }

        $saham->update($data);

        return response()->json($saham->fresh());
    }

    
    public function destroy($kode)
    {
        $saham = Saham::find(strtoupper($kode));

        if (! $saham) {
            return response()->json([
                'detail' => "Saham dengan kode $kode tidak ditemukan",
            ], 404);
        }

        $saham->delete();

        return response()->json([
            'detail' => "Saham dengan kode $kode berhasil dihapus",
        ]);
    }
}
