<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'snapshot_date',
        'period',
        'peringkat_kl',
        'summary_pagu',
        'summary_realisasi',
        'summary_sisa',
        'summary_persentase',
        'meta_info',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'meta_info' => 'array',
            'summary_pagu' => 'float',
            'summary_realisasi' => 'float',
            'summary_sisa' => 'float',
            'summary_persentase' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function budgetRealizations(): HasMany
    {
        return $this->hasMany(BudgetRealization::class);
    }

    public function deviasiRpds(): HasMany
    {
        return $this->hasMany(DeviasiRpd::class);
    }

    public function ikpaScores(): HasMany
    {
        return $this->hasMany(IkpaScore::class);
    }
}
