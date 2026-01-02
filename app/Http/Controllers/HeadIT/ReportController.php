<?php

namespace App\Http\Controllers\HeadIT;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Notifications\ReportAssignedToYou;
use Illuminate\Support\Carbon;
use Carbon\CarbonInterval;

class ReportController extends Controller
{
    /**
     * Menampilkan dashboard Kepala IT dengan semua laporan, grafik, dan fitur pencarian
     */
public function index(Request $request)
{
    $searchTerm     = $request->query('search');
    $filterStatus   = $request->query('filter_status');
    $filterCategory = $request->query('filter_category');
    $dateFrom       = $request->query('date_from');

    // Range untuk line chart
    //  - 12_months (default)
    //  - year (butuh param ?year=2025)
    $range         = $request->query('range', '12_months');
    $year          = $request->query('year');
    $selectedMonth = $request->query('month'); // format: Y-m (mis: 2025-11)

    $query = Report::with('reporter');

    // Filter Status
    if ($filterStatus) {
        $query->where('status', $filterStatus);
    }

    // Filter Kategori
    if ($filterCategory) {
        $query->where('kategori', $filterCategory);
    }

    // Tambahkan Pencarian Nama/Email/Deskripsi
    if ($searchTerm) {
        $query->where(function ($q) use ($searchTerm) {
            $q->where('nama_pelapor', 'like', '%' . $searchTerm . '%')
                ->orWhere('kategori', 'like', '%' . $searchTerm . '%')
                ->orWhere('deskripsi_pengajuan', 'like', '%' . $searchTerm . '%')
                ->orWhereHas('reporter', function ($reporterQuery) use ($searchTerm) {
                    $reporterQuery->where('email', 'like', '%' . $searchTerm . '%');
                });
        });
    }

    // Filter Tanggal
    if ($dateFrom) {
        $query->whereDate('tanggal_pengajuan', '>=', $dateFrom);
    }

    // Ambil data laporan yang difilter dengan pagination
    $reports = $query->orderBy('created_at', 'desc')
        ->paginate(10)
        ->withQueryString();

    // === PENGUMPULAN DATA KARTU (STATISTIK) ===

    $totalReports   = Report::count();
    $pendingReports = Report::where('status', 'pending')->count();

    $averageMinutes = Report::whereIn('status', ['completed', 'rated'])
        ->whereNotNull('start_time')
        ->whereNotNull('end_time')
        ->select(DB::raw('AVG(TIMESTAMPDIFF(MINUTE, start_time, end_time)) as avg_duration'))
        ->value('avg_duration');

    $averageCompletionTime = "N/A";

    if ($averageMinutes && $averageMinutes > 0) {
        $totalMinutes = round($averageMinutes);
        $averageCompletionTime = CarbonInterval::minutes($totalMinutes)
            ->cascade()
            ->forHumans(['short' => true]);
    }

    // === DATA UNTUK CHART ===

    // 1) Jumlah laporan per status
    $statusCounts = Report::select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->pluck('total', 'status');

    // 2) Query dasar untuk laporan selesai per HARI
    $completedDailyQuery = Report::select(
            DB::raw('DATE(tanggal_pengajuan) as date'),
            DB::raw('COUNT(*) as total')
        )
        ->whereIn('status', ['completed', 'rated'])
        ->whereNotNull('tanggal_pengajuan');

    if ($range === '12_months') {
        // 12 bulan terakhir
        $completedDailyQuery->whereDate(
            'tanggal_pengajuan',
            '>=',
            now()->subMonths(11)->startOfMonth()
        );
    } elseif ($range === 'year' && $year) {
        // 1 tahun penuh
        $completedDailyQuery->whereYear('tanggal_pengajuan', $year);
    }

    // Kalau user klik chip bulan → batasi harian di bulan itu
    if ($selectedMonth) {
        $completedDailyQuery->whereRaw(
            'DATE_FORMAT(tanggal_pengajuan, "%Y-%m") = ?',
            [$selectedMonth]
        );
    }

    $completedPerDay = $completedDailyQuery
        ->groupBy('date')
        ->orderBy('date')
        ->get();

    $dailyLabels = $completedPerDay->pluck('date');   // ['2025-11-01', ...]
    $dailyTotals = $completedPerDay->pluck('total');  // [1, 3, 2, ...]

    // 3) Ringkasan kumulatif per BULAN (untuk chip + mode bulanan)
    $completedMonthlyQuery = Report::select(
            DB::raw('DATE_FORMAT(tanggal_pengajuan, "%Y-%m") as month'),
            DB::raw('COUNT(*) as total')
        )
        ->whereIn('status', ['completed', 'rated'])
        ->whereNotNull('tanggal_pengajuan');

    if ($range === '12_months') {
        $completedMonthlyQuery->whereDate(
            'tanggal_pengajuan',
            '>=',
            now()->subMonths(11)->startOfMonth()
        );
    } elseif ($range === 'year' && $year) {
        $completedMonthlyQuery->whereYear('tanggal_pengajuan', $year);
    }

    $completedPerMonth = $completedMonthlyQuery
        ->groupBy('month')
        ->orderBy('month')
        ->get();

    // ['2025-01' => 5, ...]
    $monthlySummary = $completedPerMonth->pluck('total', 'month');

    // === DATA FINAL UNTUK LINE CHART ===
    // - Kalau ADA $selectedMonth dan ada datanya → tampilkan HARIAN bulan tsb
    // - Kalau TIDAK → tampilkan BULANAN (rekap per bulan)
    if ($selectedMonth && $completedPerDay->count()) {
        $lineMode   = 'daily';
        $lineLabels = $dailyLabels->values();
        $lineData   = $dailyTotals->values();
    } else {
        $lineMode   = 'monthly';
        $lineLabels = $monthlySummary->keys()->values();   // ['2025-01', ...]
        $lineData   = $monthlySummary->values();           // [5, 3, ...]
    }

    $lineMax = $lineData->max() ?? 0; // untuk skala Y dinamis

    // 4) Laporan per kategori (chart horizontal)
    $categoryCounts = Report::select('kategori', DB::raw('COUNT(*) as total'))
        ->groupBy('kategori')
        ->pluck('total', 'kategori');

    // Kirim data ke view
    return view('kepala-it.dashboard', [
        'reports'               => $reports,
        'totalReports'          => $totalReports,
        'pendingReports'        => $pendingReports,
        'averageCompletionTime' => $averageCompletionTime,

        // Variabel untuk filter (agar tetap ada di form)
        'searchTerm'     => $searchTerm,
        'filterStatus'   => $filterStatus,
        'filterCategory' => $filterCategory,
        'dateFrom'       => $dateFrom,

        // Range line chart
        'range'          => $range,
        'year'           => $year,
        'selectedMonth'  => $selectedMonth,

        // Data chart
        'statusCounts'   => $statusCounts,
        'monthlySummary' => $monthlySummary,
        'lineLabels'     => $lineLabels,
        'lineData'       => $lineData,
        'lineMax'        => $lineMax,
        'lineMode'       => $lineMode,
        'categoryCounts' => $categoryCounts,
    ]);
}


    /**
     * Menampilkan halaman untuk me-manage laporan
     */
    public function manage(Report $report)
    {
        $technicians = User::where('role', 'teknisi')->get();

        return view('kepala-it.manage', [
            'report'      => $report,
            'technicians' => $technicians
        ]);
    }

    /**
     * Menyimpan perubahan dari halaman manage
     */
    public function update(Request $request, Report $report)
    {
        $validated = $request->validate([
            'status'                 => ['required', Rule::in(['accepted', 'hold', 'rejected'])],
            'status_note'            => 'nullable|string|required_if:status,hold|required_if:status,rejected',
            'assigned_technician_id' => [
                'nullable',
                'exists:users,id',
            ],
        ]);

        // 2. Siapkan data update
        $updateData = [
            'status'                 => $validated['status'],
            'status_note'            => $validated['status_note'],
            'assigned_technician_id' => $validated['assigned_technician_id'],
        ];

        // 3. Update data laporan di database
        $report->update($updateData);

        // 4. Kirim Notifikasi ke Teknisi JIKA status 'accepted' DAN ditugaskan ke seseorang
        if ($request->status == 'accepted' && $report->assigned_technician_id !== null) {
            $technician = User::find($report->assigned_technician_id);
            if ($technician) {
                $report->refresh(); // Refresh data laporan
                $technician->notify(new ReportAssignedToYou($report));
            }
        }

        // 5. Kembalikan ke dashboard Kepala IT dengan pesan sukses
        return redirect()->route('kepala.dashboard')
            ->with('success', 'Status laporan telah berhasil diperbarui!');
    }

    /**
     * Cetak/Export tampilan laporan selesai ke halaman print-friendly.
     */
    public function printView(Report $report)
    {
        // Batasi hanya untuk status selesai atau dinilai
        if (!in_array($report->status, ['completed', 'rated'])) {
            return redirect()->route('kepala.report.manage', $report)
                ->with('error', 'Hanya laporan yang telah selesai yang dapat dicetak.');
        }

        $report->load(['reporter', 'technician', 'resolution']);

        return view('kepala-it.report-print', [
            'report' => $report,
        ]);
    }

    /**
     * Cetak/Export semua laporan yang telah selesai dan diberi rating ke PDF.
     */
    public function printAllCompleted()
    {
        // 1. Ambil semua laporan yang statusnya 'completed' atau 'rated' DAN memiliki rating
        $reports = Report::with(['reporter', 'technician', 'resolution'])
            ->whereIn('status', ['completed', 'rated'])
            ->whereHas('resolution', function ($query) {
                $query->whereNotNull('rating');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        // 2. Jika tidak ada laporan, kembalikan ke dashboard dengan pesan error
        if ($reports->isEmpty()) {
            return redirect()->route('kepala.dashboard')
                ->with('error', 'Tidak ada laporan selesai yang memiliki rating untuk dicetak.');
        }

        // 3. Load view dan generate PDF
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('kepala-it.reports_all_pdf', [
            'reports' => $reports,
        ]);

        // 4. Tampilkan atau download PDF
        return $pdf->stream('semua-laporan-selesai.pdf');
    }
}
