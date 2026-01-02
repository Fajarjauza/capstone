<?php

namespace App\Http\Controllers\AdminGedung;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewReportSubmitted;
use App\Notifications\ReportComplained;

class ReportController extends Controller
{
    /**
     * Menampilkan dashboard Admin Gedung
     */
    public function index(Request $request)
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $filterStatus = $request->query('filter_status');
        $filterCategory = $request->query('filter_category');
        $search = $request->query('search');

        $query = Report::where('user_id', Auth::id())
                       ->whereNotIn('status', ['completed', 'rated', 'rejected']);

        if ($dateFrom) {
            $query->where('tanggal_pengajuan', '>=', \Carbon\Carbon::parse($dateFrom)->startOfDay());
        }
        if ($dateTo) {
            $query->where('tanggal_pengajuan', '<=', \Carbon\Carbon::parse($dateTo)->endOfDay());
        }

        if ($filterStatus && in_array($filterStatus, ['pending', 'accepted', 'on_process', 'hold'])) {
            $query->where('status', $filterStatus);
        }

        if ($filterCategory) {
            $query->where('kategori', $filterCategory);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('deskripsi_pengajuan', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $laporan = $query->orderBy('created_at', 'desc')->get();
        $totalReports = Report::where('user_id', Auth::id())->count();
        $pendingReports = Report::where('user_id', Auth::id())->where('status', 'pending')->count();
        $completedReports = Report::where('user_id', Auth::id())->whereIn('status', ['completed', 'rated'])->count();
        $rejectedReports = Report::where('user_id', Auth::id())->where('status', 'rejected')->count();

        return view('admin-gedung.dashboard', [
            'laporan' => $laporan,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filterStatus' => $filterStatus,
            'filterCategory' => $filterCategory,
            'search' => $search,
            'totalReports' => $totalReports,
            'pendingReports' => $pendingReports,
            'completedReports' => $completedReports,
            'rejectedReports' => $rejectedReports,
        ]);
    }

    /**
     * Menampilkan form untuk membuat laporan baru
     */
    public function create()
    {
        return view('admin-gedung.create');
    }

    /**
     * Menyimpan laporan baru ke database dan mengirim notifikasi
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kategori' => 'required|string|in:peminjaman,instalasi,kerusakan',
            'nama_pelapor' => 'required|string|max:255',
            'no_telp' => 'nullable|string|max:20',
            'deskripsi_pengajuan' => 'required|string',
            'foto_awal' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $reportData = [
            'user_id' => Auth::id(),
            'kategori' => $validated['kategori'],
            'nama_pelapor' => $validated['nama_pelapor'],
            'no_telp' => $validated['no_telp'],
            'tanggal_pengajuan' => now(),
            'deskripsi_pengajuan' => $validated['deskripsi_pengajuan'],
            'status' => 'pending'
        ];

        if ($request->hasFile('foto_awal') && in_array($validated['kategori'], ['peminjaman', 'instalasi', 'kerusakan'])) {
            $reportData['foto_awal'] = $request->file('foto_awal')->store('reports/initial', 'public');
        }

        $newReport = Report::create($reportData);

        $kepalaITUsers = User::where('role', 'kepala_it')->get();
        foreach ($kepalaITUsers as $user) {
            $user->notify(new NewReportSubmitted($newReport));
        }

        return redirect()->route('admin.dashboard')
                        ->with('success', 'Laporan Anda telah berhasil dikirim!');
    }

    /**
     * Menampilkan halaman untuk memberi rating
     */
    public function rateForm(Report $report)
    {
        if ($report->user_id != Auth::id()) {
            abort(403, 'ANDA TIDAK PUNYA AKSES KE LAPORAN INI.');
        }

        if ($report->status != 'completed') {
             return redirect()->route('admin.dashboard')->with('error', 'Laporan ini belum selesai dikerjakan.');
        }

        $report->load('resolution');

        return view('admin-gedung.rate', [
            'report' => $report
        ]);
    }

    /**
     * Menyimpan rating dan feedback dari Admin Gedung
     */
    public function storeRating(Request $request, Report $report)
    {
        if ($report->user_id != Auth::id() || $report->status != 'completed') {
            abort(403, 'AKSI TIDAK DIIZINKAN.');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'rating_feedback' => 'nullable|string',
        ]);

        $report->update([
            'rating' => $validated['rating'],
            'rating_feedback' => $validated['rating_feedback'],
            'status' => 'rated'
        ]);

        return redirect()->route('admin.dashboard')
                         ->with('success', 'Rating telah berhasil diberikan. Terima kasih!');
    }

    /**
     * Menyimpan komplain dari Admin Gedung dan mengubah status laporan.
     */
    public function storeComplaint(Request $request, Report $report)
    {
        // 1. Otorisasi: Pastikan user adalah pemilik & status laporan adalah 'completed'
        if ($report->user_id != Auth::id() || $report->status != 'completed') {
            abort(403, 'AKSI TIDAK DIIZINKAN.');
        }

        // 2. Validasi: Alasan komplain wajib diisi
        $validated = $request->validate([
            'complaint_note' => 'required|string|min:10',
        ]);

        // 3. Update Laporan
        $report->update([
            'status' => 'complain',
            'complaint_note' => $validated['complaint_note'],
            'rating' => null, // Reset rating jika ada
            'rating_feedback' => null, // Reset feedback jika ada
        ]);

        // 4. Kirim Notifikasi
        try {
            $kepalaITUsers = User::where('role', 'kepala_it')->get();
            // Eager load relasi untuk efisiensi
            $report->load('technician');
            $technician = $report->technician;

            foreach ($kepalaITUsers as $user) {
                $user->notify(new ReportComplained($report));
            }

            if ($technician) {
                $technician->notify(new ReportComplained($report));
            }
        } catch (\Exception $e) {
            // Lanjutkan proses meskipun notifikasi gagal, mungkin log error di sini
            \Illuminate\Support\Facades\Log::error('Gagal mengirim notifikasi komplain: ' . $e->getMessage());
        }

        // 5. Redirect dengan pesan sukses
        return redirect()->route('admin.dashboard')
                         ->with('success', 'Komplain Anda telah berhasil dikirim dan akan segera ditindaklanjuti.');
    }

    public function show(Report $report)
    {
        if ($report->user_id != Auth::id()) {
            abort(403, 'ANDA TIDAK PUNYA AKSES KE LAPORAN INI.');
        }

        

        $report->load('resolution', 'technician');

        return view('admin-gedung.show', [
            'report' => $report
        ]);
    }

    public function history(Request $request)
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $filterStatus = $request->query('filter_status');
        $filterCategory = $request->query('filter_category');
        $search = $request->query('search');

        $query = Report::where('user_id', Auth::id())
                       ->whereIn('status', ['completed', 'rated', 'rejected']);

        if ($dateFrom) {
            $query->where('tanggal_pengajuan', '>=', \Carbon\Carbon::parse($dateFrom)->startOfDay());
        }
        if ($dateTo) {
            $query->where('tanggal_pengajuan', '<=', \Carbon\Carbon::parse($dateTo)->endOfDay());
        }

        if ($filterStatus && in_array($filterStatus, ['completed', 'rated', 'rejected'])) {
            $query->where('status', $filterStatus);
        }

        if ($filterCategory) {
            $query->where('kategori', $filterCategory);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('deskripsi_pengajuan', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $laporan = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin-gedung.history', [
            'laporan' => $laporan,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filterStatus' => $filterStatus,
            'filterCategory' => $filterCategory,
            'search' => $search,
        ]);
    }
}
