<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Endpoint KHUSUS DEMO untuk memicu respons lambat dan error 500
 * agar fitur monitoring ada datanya. Hanya aktif jika APP_ENV=local.
 */
class UjiController extends Controller
{
    /** GET /api/uji/lambat?ms=800 */
    public function lambat(Request $request)
    {
        $ms = max(0, min((int) $request->query('ms', 500), 3000));
        usleep($ms * 1000);

        return response()->json([
            'detail' => "Respons sengaja ditunda $ms ms untuk pengujian latency",
            'ms'     => $ms,
        ]);
    }

    /** GET /api/uji/error */
    public function error()
    {
        return response()->json([
            'detail' => 'Error 500',
        ], 500);
    }
}
