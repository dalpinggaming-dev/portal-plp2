<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berkas;
use App\Models\Peserta;
use App\Models\SekolahMitra;
use App\Models\Sertifikat;

class DashboardController extends Controller
{
    public function index()
    {
        $status = Peserta::selectRaw('status, count(*) as jml')->groupBy('status')->pluck('jml', 'status');

        return view('admin.dashboard', [
            'status' => $status,
            'total' => $status->sum(),
            'belumDitempatkan' => Peserta::where('status', 'terverifikasi')->whereNull('sekolah_mitra_id')->count(),
            'berkasBaru' => Berkas::where('status', 'diunggah')->count(),
            'sertifikat' => Sertifikat::count(),
            'sekolah' => SekolahMitra::withCount('pesertas')->orderBy('nama')->get(),
            'terbaru' => Peserta::latest()->take(8)->get(),
        ]);
    }
}
