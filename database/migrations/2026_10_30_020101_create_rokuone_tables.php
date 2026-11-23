<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('report_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('snapshot_date')->unique(); // YYYY-MM-DD
            $table->string('period')->nullable(); // e.g. September
            $table->string('peringkat_kl')->nullable(); // e.g. 55
            $table->decimal('summary_pagu', 20, 2)->default(0);
            $table->decimal('summary_realisasi', 20, 2)->default(0);
            $table->decimal('summary_sisa', 20, 2)->default(0);
            $table->decimal('summary_persentase', 8, 2)->default(0);
            $table->json('meta_info')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('budget_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_snapshot_id')->constrained('report_snapshots')->cascadeOnDelete();
            $table->string('category'); // bagian_anggaran, eselon1, satker, jenis_kewenangan, sumber_dana, jenis_kegiatan
            $table->string('kode')->nullable();
            $table->string('nama');
            $table->decimal('pagu', 20, 2)->default(0);
            $table->decimal('realisasi', 20, 2)->default(0);
            $table->decimal('sisa', 20, 2)->default(0);
            $table->decimal('persentase', 8, 2)->default(0);
            $table->json('details')->nullable(); // per jenis belanja (Pegawai, Barang, Modal, dll)
            $table->timestamps();

            $table->index(['report_snapshot_id', 'category']);
        });

        Schema::create('deviasi_rpds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_snapshot_id')->constrained('report_snapshots')->cascadeOnDelete();
            $table->string('type'); // total, pegawai, barang, modal
            $table->string('kode')->nullable();
            $table->string('nama');
            $table->json('months_data')->nullable(); // JAN - DES, TOTAL, RPD, DEVIASI
            $table->timestamps();

            $table->index(['report_snapshot_id', 'type']);
        });

        Schema::create('ikpa_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_snapshot_id')->constrained('report_snapshots')->cascadeOnDelete();
            $table->string('scope'); // kl, eselon1
            $table->string('kode')->nullable();
            $table->string('nama');
            $table->string('periode')->nullable();
            $table->decimal('revisi_dipa', 8, 2)->nullable();
            $table->decimal('deviasi_hal_iii', 8, 2)->nullable();
            $table->decimal('nilai_perencanaan', 8, 2)->nullable();
            $table->decimal('penyerapan', 8, 2)->nullable();
            $table->decimal('belanja_kontraktual', 8, 2)->nullable();
            $table->decimal('penyelesaian_tagihan', 8, 2)->nullable();
            $table->decimal('pengelolaan_up_tup', 8, 2)->nullable();
            $table->decimal('nilai_pelaksanaan', 8, 2)->nullable();
            $table->decimal('capaian_output', 8, 2)->nullable();
            $table->decimal('nilai_hasil', 8, 2)->nullable();
            $table->decimal('nilai_total', 8, 2)->nullable();
            $table->decimal('nilai_akhir', 8, 2)->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index(['report_snapshot_id', 'scope']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ikpa_scores');
        Schema::dropIfExists('deviasi_rpds');
        Schema::dropIfExists('budget_realizations');
        Schema::dropIfExists('report_snapshots');
    }
};
