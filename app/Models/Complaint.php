<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    protected $fillable = [
        'ticket_code',
        'booking_id',
        'user_id',
        'category',
        'subject',
        'description',
        'status',
        'assigned_admin_id',
        'admin_response',
        'responded_at',
        'response_minutes',
        'compensation_points',
        'customer_satisfied',
        'escalation_reason',
        'owner_decision',
        'owner_decided_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'customer_satisfied' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function ownerDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_decided_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'diproses' => 'Diproses',
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'eskalasi_owner' => 'Eskalasi Owner',
            'selesai' => 'Selesai',
            default => ucfirst($this->status),
        };
    }

    public function getFormattedResponseTimeAttribute(): string
    {
        if ($this->response_minutes === null) {
            return 'Menunggu respons';
        }
        $hours = intdiv($this->response_minutes, 60);
        $mins = $this->response_minutes % 60;
        if ($hours > 0) {
            return "{$hours} jam {$mins} mnt";
        }

        return "{$mins} mnt";
    }

    public function isWithinSla(): bool
    {
        if ($this->response_minutes === null) {
            return $this->created_at->diffInMinutes(now()) <= 1440;
        }

        return $this->response_minutes <= 1440;
    }
}
