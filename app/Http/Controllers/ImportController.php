<?php

namespace App\Http\Controllers;

use App\Models\BudgetRealization;
use App\Models\DeviasiRpd;
use App\Models\IkpaScore;
use App\Models\ReportSnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportController extends Controller
{
    public function index(): View
    {
        $snapshots = ReportSnapshot::with('creator')
            ->orderBy('snapshot_date', 'desc')
            ->get();

        return view('import.index', [
            'snapshots' => $snapshots,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'snapshot_date' => ['required', 'date_format:Y-m-d'],
            'period' => ['nullable', 'string', 'max:50'],
            'file' => ['nullable', 'file', 'max:51200'], // max 50MB
            'json_content' => ['nullable', 'string'],
        ]);

        $date = $request->input('snapshot_date');
        $period = $request->input('period') ?: 'September';
        $user = Auth::user();

        // Check if JSON file was uploaded
        $data = null;
        if ($request->hasFile('file')) {
            $uploadedFile = $request->file('file');
            $ext = strtolower($uploadedFile->getClientOriginalExtension());

            if ($ext === 'json') {
                $data = json_decode(file_get_contents($uploadedFile->getRealPath()), true);
            } elseif ($ext === 'xlsx') {
                $data = $this->convertExcelToArray($uploadedFile->getRealPath());
            }
        } elseif ($request->filled('json_content')) {
            $data = json_decode($request->input('json_content'), true);
        }

        DB::beginTransaction();
        try {
            $summary = $data['summary'] ?? [
                'pagu' => (float)$request->input('pagu', 0),
                'realisasi' => (float)$request->input('realisasi', 0),
                'sisa' => (float)$request->input('sisa', 0),
                'persentase' => (float)$request->input('persentase', 0),
            ];

            $meta = $data['meta'] ?? [
                'source' => 'Web Input Manual',
                'updated_at' => now()->format('d-m-Y H:i:s') . ' WIB (+0700 GMT)',
                'period' => $period,
            ];

            $peringkat = $data['peringkat_kl']['nilai'] ?? ($data['peringkat_kl'] ?? $request->input('peringkat_kl', '55'));
            if (is_array($peringkat)) {
                $peringkat = $peringkat['nilai'] ?? '55';
            }

            $snapshot = ReportSnapshot::updateOrCreate(
                ['snapshot_date' => $date],
                [
                    'period' => $period,
                    'peringkat_kl' => (string)$peringkat,
                    'summary_pagu' => (float)($summary['pagu'] ?? 0),
                    'summary_realisasi' => (float)($summary['realisasi'] ?? 0),
                    'summary_sisa' => (float)($summary['sisa'] ?? 0),
                    'summary_persentase' => (float)($summary['persentase'] ?? 0),
                    'meta_info' => $meta,
                    'created_by' => $user->id,
                ]
            );

            // If data payload exists, populate tables
            if (is_array($data)) {
                $categories = ['bagian_anggaran', 'eselon1', 'satker', 'jenis_kewenangan', 'sumber_dana', 'jenis_kegiatan'];
                foreach ($categories as $cat) {
                    if (!isset($data[$cat]) || !is_array($data[$cat])) continue;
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

                $devTypes = [
                    'total' => 'deviasi',
                    'pegawai' => 'deviasi_pegawai',
                    'barang' => 'deviasi_barang',
                    'modal' => 'deviasi_modal',
                ];
                foreach ($devTypes as $type => $key) {
                    if (!isset($data[$key]) || !is_array($data[$key])) continue;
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

            DB::commit();

            return redirect()->route('dashboard', ['tanggal' => $date])
                ->with('success', "Data snapshot tanggal {$date} berhasil diimpor ke SQLite.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['file' => 'Gagal memproses data: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Convert .xlsx to the expected array structure using PhpSpreadsheet.
     */
    private function convertExcelToArray(string $path): ?array
    {
        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            return null;
        }

        $wb = $spreadsheet->getSheetNames();
        $sheets = [];
        foreach ($wb as $name) {
            $sheets[strtolower(trim($name))] = $name;
        }

        $s = function ($v) { return is_null($v) ? null : trim((string)$v); };
        $n = function ($v) {
            if (is_null($v) || $v === '') return 0.0;
            if (is_numeric($v)) return (float)$v;
            $t = trim(str_replace(['Rp', ' '], '', (string)$v));
            if (str_contains($t, '%')) $t = str_replace('%', '', $t);
            // Indonesian thousands/decimal
            if (str_contains($t, ',') && str_contains($t, '.')) $t = str_replace('.', '', str_replace(',', '.', $t));
            elseif (str_contains($t, ',')) $t = str_replace(',', '.', $t);
            elseif (substr_count($t, '.') > 1) $t = str_replace('.', '', $t);
            return is_numeric($t) ? (float)$t : 0.0;
        };
        $v = function ($ws, $r, $c) { return $ws->getCell([$c, $r])->getValue(); };

        $data = [];

        // Helper: get worksheet by lowercase alias
        $getSheet = function (array $aliases) use ($spreadsheet, $sheets) {
            foreach ($aliases as $a) {
                if (isset($sheets[$a])) return $spreadsheet->getSheetByName($sheets[$a]);
            }
            return null;
        };

        // ---- IPA ----
        foreach ([['ikpa kl', 'ipa kl'] => 'ipa_kl', ['ikpa eselon 1', 'ipa eselon 1'] => 'ipa_eselon1'] as $aliases => $key) {
            $ws = $getSheet($aliases);
            if (!$ws) continue;
            $rows = [];
            foreach ($ws->getRowIterator(8) as $row) {
                $r = $row->getRowIndex();
                if (strtoupper(trim((string)$v($ws, $r, 5) ?: '')) !== 'NILAI') continue;
                $rows[] = [
                    'no' => $s($v($ws, $r, 1)), 'periode' => $s($v($ws, $r, 2)), 'kode' => $s($v($ws, $r, 3)), 'nama' => $s($v($ws, $r, 4)),
                    'revisi_dipa' => $n($v($ws, $r, 6)), 'deviasi_hal_iii' => $n($v($ws, $r, 7)), 'nilai_perencanaan' => $n($v($ws, $r, 8)),
                    'penyerapan' => $n($v($ws, $r, 9)), 'belanja_kontraktual' => $n($v($ws, $r, 10)), 'penyelesaian_tagihan' => $n($v($ws, $r, 11)),
                    'pengelolaan_up_tup' => $n($v($ws, $r, 12)), 'nilai_pelaksanaan' => $n($v($ws, $r, 13)), 'capaian_output' => $n($v($ws, $r, 14)),
                    'nilai_hasil' => $n($v($ws, $r, 15)), 'nilai_total' => $n($v($ws, $r, 16)), 'konversi_bobot' => $s($v($ws, $r, 17)),
                    'dispensasi_spm' => $n($v($ws, $r, 18)), 'nilai_akhir' => $n($v($ws, $r, 19)),
                ];
            }
            $data[$key] = $rows;
        }

        // ---- Budget sheets ----
        $types = ['Pegawai', 'Barang', 'Modal', 'Beban Bunga', 'Subsidi', 'Hibah', 'Bansos', 'Lain-Lain', 'Transfer'];
        $sheetmap = [
            'rb per bagian anggaran' => 'bagian_anggaran', 'rb eselon 1' => 'eselon1',
            'rb per jenis kegiatan' => 'jenis_kegiatan', 'rb per jenis kewenangan' => 'jenis_kewenangan',
            'rb satker' => 'satker', 'rb per sumber dana' => 'sumber_dana',
        ];
        foreach ($sheetmap as $sheetName => $key) {
            $ws = $getSheet([$sheetName]);
            if (!$ws) continue;
            $records = []; $current = null;
            foreach ($ws->getRowIterator(7) as $row) {
                $r = $row->getRowIndex();
                $name = $s($v($ws, $r, 2));
                if ($name) $current = $name;
                $status = $s($v($ws, $r, 3));
                if ($current && $status && in_array(strtoupper($status), ['PAGU', 'REALISASI', 'SISA'])) {
                    $rec = ['nama' => $current, 'status' => strtoupper($status)];
                    foreach ($types as $j => $t) {
                        $rec[strtolower(str_replace(' ', '_', $t))] = $n($v($ws, $r, 4 + $j));
                    }
                    $rec['total'] = $n($v($ws, $r, 13));
                    $records[] = $rec;
                }
            }
            $grouped = [];
            foreach ($records as $rec) {
                $grouped[$rec['nama']][$rec['status']] = $rec;
            }
            $out = [];
            foreach ($grouped as $name => $g) {
                $pg = $g['PAGU'] ?? []; $rl = $g['REALISASI'] ?? []; $ss = $g['SISA'] ?? [];
                if (!$pg && !$rl) continue;
                $pagu = $pg['total'] ?? 0; $real = $rl['total'] ?? 0; $sisa = $ss['total'] ?? max(0, $pagu - $real);
                $jenis = [];
                foreach ($types as $t) {
                    $k = strtolower(str_replace(' ', '_', $t));
                    $jenis[$k] = [
                        'pagu' => $pg[$k] ?? 0, 'realisasi' => $rl[$k] ?? 0, 'sisa' => $ss[$k] ?? 0,
                    ];
                }
                $out[] = ['nama' => $name, 'pagu' => $pagu, 'realisasi' => $real, 'sisa' => $sisa, 'jenis' => $jenis];
            }
            $data[$key] = $out;
        }

        // ---- Deviasi sheets ----
        foreach (['deviasi' => 'deviasi', 'deviasi pegawai' => 'deviasi_pegawai', 'deviasi barang' => 'deviasi_barang', 'deviasi modal' => 'deviasi_modal'] as $sn => $key) {
            $ws = $getSheet([$sn]);
            if (!$ws) continue;
            // Find header row
            $headerRow = null;
            foreach ($ws->getRowIterator() as $row) {
                $r = $row->getRowIndex();
                $c2 = strtoupper(trim((string)$v($ws, $r, 2) ?: ''));
                if ($c2 === 'KDPDTT') {
                    $c3 = strtoupper(trim((string)$v($ws, $r, 3) ?: ''));
                    if ($c3 === 'JAN' || $c3 === 'JAN') {
                        $headerRow = $r;
                        break;
                    }
                }
            }
            if (!$headerRow) continue;
            $months = []; $series = ['rpd' => [], 'realisasi' => [], 'deviasi' => []];
            for ($col = 3; $col <= $ws->getHighestColumn(); $col++) {
                $month = $s($v($ws, $headerRow, $col));
                if (!$month || !in_array(strtoupper($month), ['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','SEPT','OKT','NOV','DES'])) continue;
                $months[] = $month;
                foreach (['rpd', 'realisasi', 'deviasi'] as $j => $k) {
                    $cell = $v($ws, $headerRow + 1 + $j, $col);
                    $series[$k][] = (is_null($cell) || $cell === '' || (is_string($cell) && str_starts_with($cell, '#'))) ? null : $n($cell) * 100;
                }
            }
            $data[$key] = ['months' => $months, 'series' => $series];
        }

        // ---- Peringkat KL ----
        $ws = $getSheet(['peringkat kl']);
        if ($ws) {
            $data['peringkat_kl'] = $v($ws, 1, 1);
        }

        // ---- Summary ----
        $ba = $data['bagian_anggaran'][0] ?? [];
        $p = (float)($ba['pagu'] ?? 0);
        $r = (float)($ba['realisasi'] ?? 0);
        $data['summary'] = [
            'pagu' => $p, 'realisasi' => $r, 'sisa' => (float)($ba['sisa'] ?? max(0, $p - $r)),
            'persentase' => $p ? round($r / $p * 100, 2) : 0,
            'jumlah_eselon1' => count($data['eselon1'] ?? []),
            'jumlah_satker' => count($data['satker'] ?? []),
        ];

        return $data;
    }

    public function destroy(ReportSnapshot $snapshot): RedirectResponse
    {
        $date = $snapshot->snapshot_date;
        $snapshot->delete();

        return redirect()->route('import.index')
            ->with('info', "Snapshot tanggal {$date} berhasil dihapus.");
    }
}
