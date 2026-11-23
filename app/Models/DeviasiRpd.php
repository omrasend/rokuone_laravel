<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviasiRpd extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_snapshot_id',
        'type',
        'kode',
        'nama',
        'months_data',
    ];

    protected function casts(): array
    {
        return [
            'months_data' => 'array',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ReportSnapshot::class, 'report_snapshot_id');
    }
}
