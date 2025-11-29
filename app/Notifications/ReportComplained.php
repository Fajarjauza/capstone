<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Report;

class ReportComplained extends Notification implements ShouldQueue
{
    use Queueable;

    protected $report;

    /**
     * Create a new notification instance.
     */
    public function __construct(Report $report)
    {
        $this->report = $report;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $reportId = $this->report->id;
        // Menggunakan nama_pelapor sebagai fallback jika relasi reporter tidak ada
        $complainerName = $this->report->reporter->name ?? $this->report->nama_pelapor;

        // Tentukan URL berdasarkan peran notifiable
        $url = '#';
        if ($notifiable->role === 'kepala_it') {
            $url = route('kepala.report.manage', $this->report);
        } elseif ($notifiable->role === 'teknisi') {
            // Teknisi diarahkan ke halaman detail tugas mereka
            $url = route('teknisi.task.show', $this->report);
        }

        return [
            'report_id' => $reportId,
            'title' => 'Laporan Dikomplain',
            'message' => "Laporan #{$reportId} ({$this->report->kategori}) dikomplain oleh {$complainerName}. Mohon ditindaklanjuti.",
            'url' => $url,
        ];
    }
}