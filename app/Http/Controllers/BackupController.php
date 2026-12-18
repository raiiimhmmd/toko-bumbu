<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\ActivityLogger;
use App\Services\BackupService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('backup.index', [
            'terakhir' => ActivityLog::where('action', 'backup')->latest('id')->first(),
            'logs' => ActivityLog::with('user')->latest('id')->paginate(25),
        ]);
    }

    /** Arsip yang bisa dibaca/dicetak (simpan sebagai PDF). Bukan untuk restore. */
    public function arsip(Request $request): View
    {
        $request->validate(['dari' => ['nullable', 'date'], 'sampai' => ['nullable', 'date']]);

        $dari = $request->query('dari') ? Carbon::parse($request->query('dari'))->startOfDay() : now()->startOfMonth();
        $sampai = $request->query('sampai') ? Carbon::parse($request->query('sampai'))->endOfDay() : now()->endOfDay();
        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }

        return view('backup.arsip', [
            'dari' => $dari,
            'sampai' => $sampai,
            'products' => Product::with('category')->orderBy('name')->get(),
            'sales' => Sale::with('user')->whereBetween('sold_at', [$dari, $sampai])->orderBy('sold_at')->get(),
            'purchases' => Purchase::with(['supplier', 'user'])
                ->whereBetween('purchased_at', [$dari->toDateString(), $sampai->toDateString()])->orderBy('purchased_at')->get(),
        ]);
    }

    public function download(BackupService $backup): StreamedResponse
    {
        $sql = $backup->dump();
        ActivityLogger::record('backup', 'Backup database diunduh');

        return response()->streamDownload(fn () => print($sql), 'backup-toko-bumbu-'.now()->format('Ymd-His').'.sql', ['Content-Type' => 'application/sql']);
    }

    public function restore(Request $request, BackupService $backup): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'konfirmasi' => ['accepted'],
        ], ['konfirmasi.accepted' => 'Centang kotak konfirmasi dulu. Restore menimpa seluruh data saat ini.']);

        $n = $backup->restore(file_get_contents($request->file('file')->getRealPath()));
        ActivityLogger::record('restore', "Restore database ({$n} perintah)");

        return back()->with('ok', 'Data berhasil dipulihkan dari backup.');
    }
}
