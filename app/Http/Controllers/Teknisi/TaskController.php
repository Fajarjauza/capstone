<?php

namespace App\Http\Controllers\Teknisi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Report;
use App\Models\Resolution;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ReportCompletedByTechnician;

class TaskController extends Controller
{
    /**
     * Menampilkan dashboard Teknisi dengan daftar tugas
     */
    public function index(Request $request)
    {
        $teknisiId = Auth::id();
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $kategori = $request->query('kategori');

        $tasksActiveQuery = Report::where('assigned_technician_id', $teknisiId)
                       ->whereIn('status', ['accepted', 'on_process', 'complain'])
                       ->with('reporter')
                       ->orderBy('status', 'asc');

        if ($dateFrom || $dateTo) {
            if ($dateFrom && $dateTo) {
                $tasksActiveQuery->whereBetween('tanggal_pengajuan', [$dateFrom, $dateTo]);
            } elseif ($dateFrom) {
                $tasksActiveQuery->whereDate('tanggal_pengajuan', '>=', $dateFrom);
            } elseif ($dateTo) {
                $tasksActiveQuery->whereDate('tanggal_pengajuan', '<=', $dateTo);
            }
        }

        if (!empty($kategori)) {
            $tasksActiveQuery->where('kategori', $kategori);
        }

        $tasksActive = $tasksActiveQuery->get();

        $tasksClaimableQuery = Report::whereIn('status', ['pending', 'accepted'])
                          ->whereNull('assigned_technician_id')
                          ->with('reporter')
                          ->orderBy('created_at', 'asc');

        if ($dateFrom || $dateTo) {
            if ($dateFrom && $dateTo) {
                $tasksClaimableQuery->whereBetween('tanggal_pengajuan', [$dateFrom, $dateTo]);
            } elseif ($dateFrom) {
                $tasksClaimableQuery->whereDate('tanggal_pengajuan', '>=', $dateFrom);
            } elseif ($dateTo) {
                $tasksClaimableQuery->whereDate('tanggal_pengajuan', '<=', $dateTo);
            }
        }

        if (!empty($kategori)) {
            $tasksClaimableQuery->where('kategori', $kategori);
        }

        $tasksClaimable = $tasksClaimableQuery->get();

        $totalReports = Report::where('assigned_technician_id', $teknisiId)
            ->when($kategori, function($q) use ($kategori) {
                return $q->where('kategori', $kategori);
            })->count();

        $pendingReports = Report::where('assigned_technician_id', $teknisiId)
            ->where('status', 'pending')
            ->when($kategori, function($q) use ($kategori) {
                return $q->where('kategori', $kategori);
            })->count();

        $avgDurationQuery = Report::where('assigned_technician_id', $teknisiId)
            ->whereIn('status', ['completed', 'rated'])
            ->when($kategori, function($q) use ($kategori) {
                return $q->where('kategori', $kategori);
            });

        $avgDurationMinutes = $avgDurationQuery->whereNotNull('duration_minutes')->avg('duration_minutes');

        if ($avgDurationMinutes === null) {
            $avgDurationLabel = '—';
        } else {
            $avg = (int) round($avgDurationMinutes);
            if ($avg >= 60) {
                $hours = floor($avg / 60);
                $minutes = $avg % 60;
                $avgDurationLabel = $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'm' : '');
            } else {
                $avgDurationLabel = $avg . 'm';
            }
        }

        $categories = Report::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('teknisi.dashboard', [
            'tasksActive' => $tasksActive,
            'tasksClaimable' => $tasksClaimable,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'kategori' => $kategori,
            'categories' => $categories,
            'totalReports' => $totalReports,
            'pendingReports' => $pendingReports,
            'avgDurationLabel' => $avgDurationLabel,
        ]);
    }

    /**
     * Memulai pekerjaan (mengubah status ke 'on_process' dan set timer)
     */
    public function start(Report $report)
    {
        if ($report->assigned_technician_id != Auth::id()) {
            abort(403, 'ANDA TIDAK PUNYA AKSES KE TUGAS INI.');
        }

        $report->update([
        'status' => 'on_process',
        'start_time' => now()
    ]);

        return redirect()->route('teknisi.dashboard')
                         ->with('success', 'Pekerjaan telah dimulai!');
    }

    public function completeForm(Report $report)
    {
        if ($report->assigned_technician_id != Auth::id()) {
            abort(403, 'ANDA TIDAK PUNYA AKSES KE TUGAS INI.');
        }

        if ($report->status != 'on_process') {
             return redirect()->route('teknisi.dashboard')->with('error', 'Pekerjaan ini belum dimulai.');
        }

        return view('teknisi.complete', [
            'report' => $report,
        ]);

    }

    public function storeCompletion(Request $request, Report $report)
    {
        if ($report->assigned_technician_id != Auth::id() || $report->status != 'on_process') {
            abort(403, 'AKSI TIDAK DIIZINKAN.');
        }

        $validated = $request->validate([
            'barang' => 'nullable|string|max:255',
            'qty' => 'nullable|integer|min:0',
            'deskripsi_pekerjaan' => 'required|string',
            'foto_before' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'foto_after' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $pathBefore = $request->file('foto_before')->store('resolutions', 'public');
        $pathAfter = $request->file('foto_after')->store('resolutions', 'public');

        $endTime = now();
        $durationMinutes = $report->start_time?->diffInMinutes($endTime) ?? 0;

        $report->update([
            'status' => 'completed',
            'end_time' => $endTime,
            'duration_minutes' => $durationMinutes,
        ]);

        Resolution::updateOrCreate(
            ['report_id' => $report->id], // Kunci untuk mencari
            [ // Data untuk diupdate atau dibuat
                'barang' => $validated['barang'] ?? null,
                'qty' => $validated['qty'] ?? null,
                'deskripsi_pekerjaan' => $validated['deskripsi_pekerjaan'],
                'foto_before' => $pathBefore,
                'foto_after' => $pathAfter,
                'completion_date' => now(), // Tambahkan tanggal penyelesaian
            ]
        );

        $report->refresh();
        if ($report->reporter) {
            $report->reporter->notify(new ReportCompletedByTechnician($report));
        }

        return redirect()->route('teknisi.dashboard')
                         ->with('success', 'Pekerjaan telah selesai dan laporan terkirim!');
    }

    public function claim(Report $report)
    {
        if (!in_array($report->status, ['pending', 'accepted']) || $report->assigned_technician_id !== null) {
        return redirect()->route('teknisi.dashboard')->with('error', 'Tugas ini tidak tersedia untuk diklaim.');
    }

        $report->update([
        'assigned_technician_id' => Auth::id(),
        'status' => 'on_process',
        'start_time' => now()
    ]);

        return redirect()->route('teknisi.dashboard')->with('success', 'Tugas berhasil diklaim dan telah dimulai!');
    }

    public function show(Report $report)
    {
        if ($report->assigned_technician_id != Auth::id()) {
            abort(403, 'ANDA TIDAK PUNYA AKSES KE TUGAS INI.');
        }

        if (!in_array($report->status, ['completed', 'rated'])) {
             return redirect()->route('teknisi.dashboard')->with('error', 'Tugas ini belum selesai.');
        }

        $report->load('resolution', 'reporter');

        return view('teknisi.show', [
            'report' => $report
        ]);
    }
    public function history(Request $request)
    {
        $teknisiId = Auth::id();
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $kategori = $request->query('kategori');

        $tasksHistoryQuery = Report::where('assigned_technician_id', $teknisiId)
                        ->whereIn('status', ['completed', 'rated'])
                        ->with('reporter')
                        ->orderBy('end_time', 'desc');

        if ($dateFrom || $dateTo) {
            if ($dateFrom && $dateTo) {
                $tasksHistoryQuery->whereBetween('tanggal_pengajuan', [$dateFrom, $dateTo]);
            } elseif ($dateFrom) {
                $tasksHistoryQuery->whereDate('tanggal_pengajuan', '>=', $dateFrom);
            } elseif ($dateTo) {
                $tasksHistoryQuery->whereDate('tanggal_pengajuan', '<=', $dateTo);
            }
        }

        if (!empty($kategori)) {
            $tasksHistoryQuery->where('kategori', $kategori);
        }

        $tasksHistory = $tasksHistoryQuery->paginate(10);

        $categories = Report::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('teknisi.history', [
            'tasksHistory' => $tasksHistory,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'kategori' => $kategori,
            'categories' => $categories,
        ]);
    }
}
