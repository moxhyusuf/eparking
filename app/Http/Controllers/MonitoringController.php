<?php

namespace App\Http\Controllers;

use App\Models\Jukir;
use App\Models\Setoran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $jukirQuery = Jukir::query();
        $bulanQuery = Jukir::selectRaw('DISTINCT bulan, tahun');

        // Jika role jukir, hanya ambil data milik user yang sedang login
        if ($user->role === 'jukir') {
            $jukirQuery->where('user_id', $user->id);
            $bulanQuery->where('user_id', $user->id);
        }

        $jukirs = $jukirQuery
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('id')
            ->get();

        $bulanTersedia = $bulanQuery
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get()
            ->map(fn($j) => [
                'value' => $j->bulan,
                'label' => \Carbon\Carbon::createFromDate($j->tahun, $j->bulan, 1)->translatedFormat('F Y'),
                'tahun' => $j->tahun,
            ]);

        return view('monitoring.index', compact('jukirs', 'bulanTersedia'));
    }

    public function show(Request $request, $id)
    {
        $jukir = Jukir::findOrFail($id);

        // Jukir hanya boleh melihat data miliknya sendiri (berdasarkan user_id)
        if (Auth::user()->role === 'jukir' && (int) $jukir->user_id !== (int) Auth::id()) {
            return redirect()->route('monitoring.index');
        }

        $setorans = Setoran::where('jukir_id', $jukir->id)
            ->orderBy('tanggal')
            ->get();

        $totalR2         = $setorans->sum('r2');
        $totalR4         = $setorans->sum('r4');
        $totalPendapatan = $totalR2 + $totalR4;

        return view('monitoring.show', compact(
            'jukir',
            'setorans',
            'totalR2',
            'totalR4',
            'totalPendapatan'
        ));
    }
}
