<?php

namespace App\Http\Controllers;

use App\Models\BudgetRealization;
use App\Models\DeviasiRpd;
use App\Models\IkpaScore;
use App\Models\ReportSnapshot;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $dates = ReportSnapshot::orderBy('snapshot_date', 'desc')->pluck('snapshot_date')->all();
        $selectedDate = $request->query('tanggal');

        if (!$selectedDate || !in_array($selectedDate, $dates, true)) {
            $selectedDate = $dates[0] ?? null;
        }

        $snapshot = $selectedDate
            ? ReportSnapshot::where('snapshot_date', $selectedDate)->first()
            : null;

        $page = $request->query('page', 'ikhtisar');

        $navItems = [
            ['page' => 'ikhtisar', 'key' => 'ikhtisar', 'title' => 'Ikhtisar', 'icon' => 'bi-grid-1x2-fill'],
            ['page' => 'ipa_kl', 'key' => 'ipa_kl', 'title' => 'Indikator Pelaksanaan Anggaran KL', 'icon' => 'bi-award'],
            ['page' => 'ipa_eselon1', 'key' => 'ipa_eselon1', 'title' => 'Indikator Pelaksanaan Anggaran Eselon 1', 'icon' => 'bi-speedometer2'],
            ['page' => 'rb_eselon1', 'key' => 'eselon1', 'title' => 'Realisasi Belanja Eselon 1 Per Jenis Belanja', 'icon' => 'bi-diagram-3'],
            ['page' => 'satker', 'key' => 'satker', 'title' => 'Realisasi Belanja Satker Per Jenis Belanja', 'icon' => 'bi-buildings'],
            ['page' => 'sumber_dana', 'key' => 'sumber_dana', 'title' => 'Realisasi Belanja Per Sumber Dana', 'icon' => 'bi-cash-coin'],
            ['page' => 'kegiatan', 'key' => 'jenis_kegiatan', 'title' => 'Realisasi Belanja per Jenis Kegiatan', 'icon' => 'bi-list-check'],
            ['page' => 'kewenangan', 'key' => 'jenis_kewenangan', 'title' => 'Realisasi Belanja Per Jenis Kewenangan', 'icon' => 'bi-layers'],
            ['page' => 'deviasi', 'key' => 'deviasi', 'title' => 'Deviasi', 'icon' => 'bi-graph-up-arrow'],
            ['page' => 'peringkat_kl', 'key' => 'peringkat_kl', 'title' => 'Peringkat KL', 'icon' => 'bi-trophy'],
        ];

        $currentNav = collect($navItems)->firstWhere('page', $page) ?? $navItems[0];

        $data = [
            'dates' => $dates,
            'selectedDate' => $selectedDate,
            'snapshot' => $snapshot,
            'navItems' => $navItems,
            'currentNav' => $currentNav,
            'page' => $currentNav['page'],
            'summary' => [
                'pagu' => $snapshot?->summary_pagu ?? 0,
                'realisasi' => $snapshot?->summary_realisasi ?? 0,
                'sisa' => $snapshot?->summary_sisa ?? 0,
                'persentase' => $snapshot?->summary_persentase ?? 0,
            ],
            'ipaKl' => $snapshot ? IkpaScore::where('report_snapshot_id', $snapshot->id)->where('scope', 'kl')->first() : null,
            'ipaEselon1' => $snapshot ? IkpaScore::where('report_snapshot_id', $snapshot->id)->where('scope', 'eselon1')->get() : collect(),
            'realizations' => collect(),
            'deviasi' => collect(),
            'pieItems' => [],
        ];

        if ($snapshot) {
            $catMap = [
                'rb_eselon1' => 'eselon1',
                'satker' => 'satker',
                'sumber_dana' => 'sumber_dana',
                'kegiatan' => 'jenis_kegiatan',
                'kewenangan' => 'jenis_kewenangan',
            ];

            if (isset($catMap[$page])) {
                $data['realizations'] = BudgetRealization::where('report_snapshot_id', $snapshot->id)
                    ->where('category', $catMap[$page])
                    ->get();
            }

            if ($page === 'deviasi') {
                $data['deviasi'] = DeviasiRpd::where('report_snapshot_id', $snapshot->id)->get();
            }

            // Pie chart data on Ikhtisar (based on Eselon 1 or Sumber Dana)
            if ($page === 'ikhtisar') {
                $eselonItems = BudgetRealization::where('report_snapshot_id', $snapshot->id)
                    ->where('category', 'eselon1')
                    ->get();

                $data['pieItems'] = $eselonItems->map(fn($item) => [
                    'nama' => $item->nama,
                    'nilai' => $item->realisasi,
                    'pagu' => $item->pagu,
                ])->all();
            }
        }

        return view('dashboard.index', $data);
    }
}
