<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRealization extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_snapshot_id',
        'category',
        'kode',
        'nama',
        'pagu',
        'realisasi',
        'sisa',
        'persentase',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'pagu' => 'float',
            'realisasi' => 'float',
            'sisa' => 'float',
            'persentase' => 'float',
            'details' => 'array',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ReportSnapshot::class, 'report_snapshot_id');
    }
}
