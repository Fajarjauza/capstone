<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'assigned_technician_id',
        'kategori',
        'nama_pelapor',
        'no_telp',
        'tanggal_pengajuan',
        'deskripsi_pengajuan',
        'foto_awal',
        'status',
        'status_note',
        'complaint_note', // Ditambahkan untuk fitur komplain
        'start_time',
        'end_time',
        'duration_minutes',
        'rating',
        'rating_feedback',
    ];

    /**
     *
     */
    public function reporter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     *
     */
    public function technician()
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function resolution()
    {
    return $this->hasOne(Resolution::class);
    }
}
