<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IkpaScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_snapshot_id',
        'scope',
        'kode',
        'nama',
        'periode',
        'revisi_dipa',
        'deviasi_hal_iii',
        'nilai_perencanaan',
        'penyerapan',
        'belanja_kontraktual',
        'penyelesaian_tagihan',
        'pengelolaan_up_tup',
        'nilai_pelaksanaan',
        'capaian_output',
        'nilai_hasil',
        'nilai_total',
        'nilai_akhir',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'revisi_dipa' => 'float',
            'deviasi_hal_iii' => 'float',
            'nilai_perencanaan' => 'float',
            'penyerapan' => 'float',
            'belanja_kontraktual' => 'float',
            'penyelesaian_tagihan' => 'float',
            'pengelolaan_up_tup' => 'float',
            'nilai_pelaksanaan' => 'float',
            'capaian_output' => 'float',
            'nilai_hasil' => 'float',
            'nilai_total' => 'float',
            'nilai_akhir' => 'float',
            'raw_data' => 'array',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ReportSnapshot::class, 'report_snapshot_id');
    }
}
