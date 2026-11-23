<?php

namespace Database\Seeders;

use App\Models\BudgetRealization;
use App\Models\DeviasiRpd;
use App\Models\IkpaScore;
use App\Models\ReportSnapshot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RokuoneDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users — cari berdasarkan NIP (user inti udah di DatabaseSeeder)
        $admin = User::updateOrCreate(
            ['nip' => '123456789012345678'],
            [
                'name' => 'Rizki',
                'password' => Hash::make('x'),
                'role' => 'admin',
            ]
        );

        $operator = User::updateOrCreate(
            ['nip' => '223456789012345678'],
            [
                'name' => 'Rasendriya',
                'password' => Hash::make('x'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['nip' => '323456789012345678'],
            [
                'name' => 'Indraprakoso',
                'password' => Hash::make('x'),
                'role' => 'admin',
            ]
        );

        // 2. Seed Snapshot data from rokuone_dashboard JSON archives
        $sourceDir = '/home/omrasend/File_lokal/rokuone_dashboard';
        $jsonFiles = glob($sourceDir . '/database/*.json');
        if (empty($jsonFiles) && file_exists($sourceDir . '/data.json')) {
            $jsonFiles = [$sourceDir . '/data.json'];
        }

        sort($jsonFiles);

        foreach ($jsonFiles as $filePath) {
            $content = @file_get_contents($filePath);
            if (!$content) {
                continue;
            }
            $data = json_decode($content, true);
            if (!is_array($data)) {
                continue;
            }

            // Extract date
            $baseName = basename($filePath, '.json');
            $date = $baseName;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $rawUpdated = (string)($data['meta']['updated_at'] ?? '');
                if (preg_match('/(\d{2})-(\d{2})-(\d{4})/', $rawUpdated, $m)) {
                    $date = "{$m[3]}-{$m[2]}-{$m[1]}";
                } else {
                    $date = date('Y-m-d');
                }
            }

            $summary = $data['summary'] ?? [];
            $meta = $data['meta'] ?? [];
            $peringkatKl = $data['peringkat_kl']['nilai'] ?? ($data['peringkat_kl'] ?? null);
            if (is_array($peringkatKl)) {
                $peringkatKl = $peringkatKl['nilai'] ?? '55';
            }

            $snapshot = ReportSnapshot::updateOrCreate(
                ['snapshot_date' => $date],
                [
                    'period' => $meta['period'] ?? 'September',
                    'peringkat_kl' => (string)$peringkatKl,
                    'summary_pagu' => (float)($summary['pagu'] ?? 0),
                    'summary_realisasi' => (float)($summary['realisasi'] ?? 0),
                    'summary_sisa' => (float)($summary['sisa'] ?? 0),
                    'summary_persentase' => (float)($summary['persentase'] ?? 0),
                    'meta_info' => $meta,
                    'created_by' => $admin->id,
                ]
            );

            // Seed budget realizations
            $categories = [
                'bagian_anggaran',
                'eselon1',
                'satker',
                'jenis_kewenangan',
                'sumber_dana',
                'jenis_kegiatan',
            ];

            foreach ($categories as $cat) {
                if (!isset($data[$cat]) || !is_array($data[$cat])) {
                    continue;
                }
                foreach ($data[$cat] as $row) {
                    $pagu = (float)($row['pagu'] ?? 0);
                    $real = (float)($row['realisasi'] ?? 0);
                    $sisa = (float)($row['sisa'] ?? max(0, $pagu - $real));
                    $pct = $pagu > 0 ? ($real / $pagu * 100) : 0;

                    BudgetRealization::updateOrCreate(
                        [
                            'report_snapshot_id' => $snapshot->id,
                            'category' => $cat,
                            'nama' => $row['nama'] ?? '-',
                        ],
                        [
                            'kode' => $row['kode'] ?? null,
                            'pagu' => $pagu,
                            'realisasi' => $real,
                            'sisa' => $sisa,
                            'persentase' => round($pct, 2),
                            'details' => $row['types'] ?? null,
                        ]
                    );
                }
            }

            // Seed Deviasi
            $devTypes = [
                'total' => 'deviasi',
                'pegawai' => 'deviasi_pegawai',
                'barang' => 'deviasi_barang',
                'modal' => 'deviasi_modal',
            ];

            foreach ($devTypes as $type => $key) {
                if (!isset($data[$key]) || !is_array($data[$key])) {
                    continue;
                }
                foreach ($data[$key] as $row) {
                    $unitName = $row['eselon1'] ?? ($row['nama'] ?? ($row['satker'] ?? 'Unit'));
                    DeviasiRpd::updateOrCreate(
                        [
                            'report_snapshot_id' => $snapshot->id,
                            'type' => $type,
                            'nama' => $unitName,
                        ],
                        [
                            'kode' => $row['kode'] ?? null,
                            'months_data' => $row,
                        ]
                    );
                }
            }

            // Seed IKPA
            if (isset($data['ipa_kl']) && is_array($data['ipa_kl'])) {
                foreach ($data['ipa_kl'] as $row) {
                    IkpaScore::updateOrCreate(
                        [
                            'report_snapshot_id' => $snapshot->id,
                            'scope' => 'kl',
                            'nama' => $row['nama'] ?? 'KEMENTERIAN DESA DAN PEMBANGUNAN DAERAH TERTINGGAL',
                        ],
                        [
                            'kode' => $row['kode'] ?? null,
                            'periode' => $row['periode'] ?? '09',
                            'revisi_dipa' => (float)($row['revisi_dipa'] ?? 0),
                            'deviasi_hal_iii' => (float)($row['deviasi_hal_iii'] ?? 0),
                            'nilai_perencanaan' => (float)($row['nilai_perencanaan'] ?? 0),
                            'penyerapan' => (float)($row['penyerapan'] ?? 0),
                            'belanja_kontraktual' => (float)($row['belanja_kontraktual'] ?? 0),
                            'penyelesaian_tagihan' => (float)($row['penyelesaian_tagihan'] ?? 0),
                            'pengelolaan_up_tup' => (float)($row['pengelolaan_up_tup'] ?? 0),
                            'nilai_pelaksanaan' => (float)($row['nilai_pelaksanaan'] ?? 0),
                            'capaian_output' => (float)($row['capaian_output'] ?? 0),
                            'nilai_hasil' => (float)($row['nilai_hasil'] ?? 0),
                            'nilai_total' => (float)($row['nilai_total'] ?? 0),
                            'nilai_akhir' => (float)($row['nilai_akhir'] ?? 0),
                            'raw_data' => $row,
                        ]
                    );
                }
            }

            if (isset($data['ipa_eselon1']) && is_array($data['ipa_eselon1'])) {
                foreach ($data['ipa_eselon1'] as $row) {
                    IkpaScore::updateOrCreate(
                        [
                            'report_snapshot_id' => $snapshot->id,
                            'scope' => 'eselon1',
                            'nama' => $row['nama'] ?? '-',
                        ],
                        [
                            'kode' => $row['kode'] ?? null,
                            'periode' => $row['periode'] ?? '09',
                            'revisi_dipa' => (float)($row['revisi_dipa'] ?? 0),
                            'deviasi_hal_iii' => (float)($row['deviasi_hal_iii'] ?? 0),
                            'nilai_perencanaan' => (float)($row['nilai_perencanaan'] ?? 0),
                            'penyerapan' => (float)($row['penyerapan'] ?? 0),
                            'belanja_kontraktual' => (float)($row['belanja_kontraktual'] ?? 0),
                            'penyelesaian_tagihan' => (float)($row['penyelesaian_tagihan'] ?? 0),
                            'pengelolaan_up_tup' => (float)($row['pengelolaan_up_tup'] ?? 0),
                            'nilai_pelaksanaan' => (float)($row['nilai_pelaksanaan'] ?? 0),
                            'capaian_output' => (float)($row['capaian_output'] ?? 0),
                            'nilai_hasil' => (float)($row['nilai_hasil'] ?? 0),
                            'nilai_total' => (float)($row['nilai_total'] ?? 0),
                            'nilai_akhir' => (float)($row['nilai_akhir'] ?? 0),
                            'raw_data' => $row,
                        ]
                    );
                }
            }
        }
    }
}
