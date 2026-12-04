<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PendaftaranService;
use Illuminate\Http\Request;

class PendaftaranController extends Controller
{
    public function store(Request $request, PendaftaranService $layanan)
    {
        $kiriman = (string) $request->header('X-Form-Token');
        $sah = array_filter([(string) config('plp.form_token'), (string) (\App\Models\Pengaturan::semua()['gform_token'] ?? '')]);
        if ($kiriman === '' || ! collect($sah)->contains(fn ($t) => hash_equals($t, $kiriman))) {
            return response()->json(['ok' => false, 'pesan' => 'Token tidak valid.'], 401);
        }

        $data = $layanan->normalisasi((array) $request->input('jawaban', []));
        [$peserta, $ket] = $layanan->simpan($data, 'google_form');

        if (! $peserta) {
            return response()->json(['ok' => false, 'pesan' => $ket], 422);
        }

        return response()->json(['ok' => true, 'status' => $ket, 'id' => $peserta->id]);
    }
}
