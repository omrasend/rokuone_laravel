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
                // If xlsx, run python smart_import or convert script if available
                $tempPath = $uploadedFile->getRealPath();
                $tempJson = tempnam(sys_get_temp_dir(), 'roku_import_');
                $scriptPath = '/home/omrasend/File_lokal/rokuone_dashboard/convert_excel.py';

                if (file_exists($scriptPath)) {
                    $cmd = sprintf('python3 %s %s %s 2>&1', escapeshellarg($scriptPath), escapeshellarg($tempPath), escapeshellarg($tempJson));
                    exec($cmd, $output, $returnCode);

                    if ($returnCode === 0 && file_exists($tempJson)) {
                        $data = json_decode(file_get_contents($tempJson), true);
                    }
                    @unlink($tempJson);
                }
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

    public function destroy(ReportSnapshot $snapshot): RedirectResponse
    {
        $date = $snapshot->snapshot_date;
        $snapshot->delete();

        return redirect()->route('import.index')
            ->with('info', "Snapshot tanggal {$date} berhasil dihapus.");
    }
}
