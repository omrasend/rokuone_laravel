@extends('layouts.app')

@section('title', $currentNav['title'] . ' - RokuONE')

@section('content')
<div class="row g-3">
    <!-- Greeting -->
    <div class="col-12">
        <div class="p-3 mb-1">
            <h4 class="fw-bold mb-0"><i class="bi bi-hand-wave me-2 text-warning"></i>Selamat datang, {{ Auth::user()->name }}!</h4>
            <p class="text-secondary small mb-0">Dashboard Pelaporan Anggaran — Biro Keuangan & BMN</p>
        </div>
    </div>

    <!-- Top Filter Bar -->
    <div class="col-12">
        <div class="card card-custom p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <label for="dateSelect" class="small fw-bold text-secondary text-nowrap">
                        <i class="bi bi-calendar3 me-1"></i> Tanggal Snapshot:
                    </label>
                    <select id="dateSelect" class="form-select form-select-sm" style="width: auto;" onchange="changeDate(this.value)">
                        @forelse($dates as $d)
                            <option value="{{ $d }}" {{ $selectedDate === $d ? 'selected' : '' }}>
                                {{ $d }} {{ $loop->first ? '(Terbaru)' : '' }}
                            </option>
                        @empty
                            <option value="">Belum ada data</option>
                        @endforelse
                    </select>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="badge bg-secondary-subtle text-secondary border">
                        <i class="bi bi-clock-history me-1"></i> Sumber: {{ $snapshot?->meta_info['source'] ?? 'SQLite DB' }}
                    </span>
                    <span class="badge bg-primary-subtle text-primary border">
                        <i class="bi bi-calendar-event me-1"></i> Periode: {{ $snapshot?->period ?? '-' }}
                    </span>
                    @if($snapshot?->peringkat_kl)
                        <span class="badge bg-warning-subtle text-warning border">
                            <i class="bi bi-trophy-fill me-1"></i> Peringkat KL: #{{ $snapshot->peringkat_kl }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Pagu Anggaran</div>
            <div class="fs-4 fw-bold text-primary mt-1">{{ formatRp($summary['pagu']) }}</div>
            <div class="small text-secondary mt-1">Total alokasi DIPA</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Realisasi Belanja</div>
            <div class="fs-4 fw-bold text-success mt-1">{{ formatRp($summary['realisasi']) }}</div>
            <div class="small text-secondary mt-1">Serapan dana tercatat</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Sisa Anggaran</div>
            <div class="fs-4 fw-bold text-warning mt-1">{{ formatRp($summary['sisa']) }}</div>
            <div class="small text-secondary mt-1">Pagu belum terpakai</div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="text-secondary small fw-semibold text-uppercase">Persentase Serapan</div>
            <div class="fs-4 fw-bold mt-1 {{ $summary['persentase'] >= 75 ? 'text-success' : ($summary['persentase'] >= 50 ? 'text-info' : 'text-danger') }}">
                {{ formatPct($summary['persentase']) }}
            </div>
            <div class="progress mt-2" style="height: 6px;">
                <div class="progress-bar bg-success" style="width: {{ min(100, max(0, $summary['persentase'])) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Sidebar Navigation + Main Content Area -->
    <div class="col-12 col-lg-3">
        <div class="card card-custom p-2 sidebar-nav sticky-top" style="top: 1rem; z-index: 10;">
            <div class="px-3 py-2 small fw-bold text-secondary text-uppercase border-bottom border-secondary-subtle mb-2">
                Menu Laporan
            </div>
            <nav class="nav flex-column">
                @foreach($navItems as $nav)
                    <a class="nav-link {{ $page === $nav['page'] ? 'active' : '' }}" 
                       href="{{ route('dashboard', ['tanggal' => $selectedDate, 'page' => $nav['page']]) }}">
                        <i class="bi {{ $nav['icon'] }}"></i>
                        <span>{{ $nav['title'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    <div class="col-12 col-lg-9">
        <div class="card card-custom p-4">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom border-secondary-subtle">
                <div>
                    <h4 class="fw-bold mb-1">{{ $currentNav['title'] }}</h4>
                    <p class="text-secondary small mb-0">Rincian data per tanggal {{ $selectedDate }}</p>
                </div>
            </div>

            <!-- TAB 1: IKHTISAR -->
            @if($page === 'ikhtisar')
                <div class="row g-4">
                    @if(!empty($pieItems))
                        <div class="col-12">
                            <div class="p-3 rounded border border-secondary-subtle bg-body-tertiary">
                                <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Komposisi Realisasi Anggaran per Unit Eselon 1</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover table-custom align-middle">
                                        <thead>
                                            <tr>
                                                <th>Unit Kerja</th>
                                                <th class="text-end">Pagu</th>
                                                <th class="text-end">Realisasi</th>
                                                <th class="text-end" style="width: 200px;">Proporsi Realisasi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totalPie = array_sum(array_column($pieItems, 'nilai'));
                                            @endphp
                                            @foreach($pieItems as $pItem)
                                                @php
                                                    $share = $totalPie > 0 ? ($pItem['nilai'] / $totalPie * 100) : 0;
                                                @endphp
                                                <tr>
                                                    <td class="fw-semibold">{{ $pItem['nama'] }}</td>
                                                    <td class="text-end">{{ formatRp($pItem['pagu'] ?? 0) }}</td>
                                                    <td class="text-end fw-bold text-success">{{ formatRp($pItem['nilai']) }}</td>
                                                    <td>
                                                        <div class="d-flex justify-content-between small mb-1">
                                                            <span>{{ formatPct($share) }}</span>
                                                        </div>
                                                        <div class="progress" style="height: 6px;">
                                                            <div class="progress-bar bg-primary" style="width: {{ min(100, $share) }}%"></div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Highlight IKPA KL jika ada -->
                    @if($ipaKl)
                        <div class="col-12">
                            <div class="p-3 rounded border border-secondary-subtle bg-body-tertiary">
                                <h6 class="fw-bold mb-3"><i class="bi bi-award-fill text-warning me-2"></i>Ringkasan IKPA Kementerian</h6>
                                <div class="row g-3 text-center">
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 border rounded bg-body">
                                            <div class="small text-secondary">Nilai Perencanaan</div>
                                            <div class="fs-5 fw-bold text-info">{{ formatPct($ipaKl->nilai_perencanaan ?? 0) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 border rounded bg-body">
                                            <div class="small text-secondary">Nilai Pelaksanaan</div>
                                            <div class="fs-5 fw-bold text-primary">{{ formatPct($ipaKl->nilai_pelaksanaan ?? 0) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 border rounded bg-body">
                                            <div class="small text-secondary">Nilai Hasil</div>
                                            <div class="fs-5 fw-bold text-success">{{ formatPct($ipaKl->nilai_hasil ?? 0) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="p-2 border rounded bg-body">
                                            <div class="small text-secondary">Nilai Akhir Total</div>
                                            <div class="fs-5 fw-bold text-warning">{{ formatPct($ipaKl->nilai_akhir ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

            <!-- TAB 2: IKPA KL -->
            @elseif($page === 'ipa_kl')
                @if($ipaKl)
                    <div class="table-responsive">
                        <table class="table table-bordered table-custom">
                            <tbody>
                                <tr>
                                    <th class="w-25">Nama Kementerian</th>
                                    <td class="fw-bold">{{ $ipaKl->nama }}</td>
                                </tr>
                                <tr>
                                    <th>Kode Satker / KL</th>
                                    <td>{{ $ipaKl->kode ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Periode</th>
                                    <td>{{ $ipaKl->periode ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Revisi DIPA</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->revisi_dipa ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Deviasi Halaman III DIPA</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->deviasi_hal_iii ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Penyerapan Anggaran</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->penyerapan ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Belanja Kontraktual</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->belanja_kontraktual ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Penyelesaian Tagihan</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->penyelesaian_tagihan ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Pengelolaan UP dan TUP</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->pengelolaan_up_tup ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Capaian Output</th>
                                    <td class="fw-bold">{{ formatPct($ipaKl->capaian_output ?? 0) }}</td>
                                </tr>
                                <tr class="table-warning">
                                    <th class="fs-5">NILAI AKHIR IKPA</th>
                                    <td class="fs-5 fw-bold text-primary">{{ formatPct($ipaKl->nilai_akhir ?? 0) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-secondary">Data IKPA KL belum tersedia untuk tanggal ini.</div>
                @endif

            <!-- TAB 3: IKPA ESELON 1 -->
            @elseif($page === 'ipa_eselon1')
                @if($ipaEselon1->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover table-custom align-middle">
                            <thead>
                                <tr>
                                    <th>Unit Eselon 1</th>
                                    <th class="text-center">Perencanaan</th>
                                    <th class="text-center">Pelaksanaan</th>
                                    <th class="text-center">Hasil</th>
                                    <th class="text-center">Nilai Total</th>
                                    <th class="text-center fw-bold">Nilai Akhir</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($ipaEselon1 as $es)
                                    <tr>
                                        <td class="fw-semibold">{{ $es->nama }}</td>
                                        <td class="text-center">{{ formatPct($es->nilai_perencanaan ?? 0) }}</td>
                                        <td class="text-center">{{ formatPct($es->nilai_pelaksanaan ?? 0) }}</td>
                                        <td class="text-center">{{ formatPct($es->nilai_hasil ?? 0) }}</td>
                                        <td class="text-center">{{ formatPct($es->nilai_total ?? 0) }}</td>
                                        <td class="text-center fw-bold text-success">{{ formatPct($es->nilai_akhir ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-secondary">Data IKPA Eselon 1 belum tersedia.</div>
                @endif

            <!-- TAB 4: DEVIASI -->
            @elseif($page === 'deviasi')
                @if($deviasi->isNotEmpty())
                    @php
                        $groupedDev = $deviasi->groupBy('type');
                    @endphp
                    <ul class="nav nav-pills mb-3" id="devTabs">
                        @foreach($groupedDev as $dType => $items)
                            <li class="nav-item">
                                <button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-{{ $dType }}">
                                    Deviasi {{ ucfirst($dType) }}
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    <div class="tab-content">
                        @foreach($groupedDev as $dType => $items)
                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $dType }}">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered table-custom align-middle" style="font-size: 0.85rem;">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Unit</th>
                                                <th>Jan</th><th>Feb</th><th>Mar</th><th>Apr</th><th>Mei</th><th>Jun</th>
                                                <th>Jul</th><th>Ags</th><th>Sep</th><th>Okt</th><th>Nov</th><th>Des</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($items as $row)
                                                @php $m = $row->months_data ?? []; @endphp
                                                <tr>
                                                    <td class="fw-semibold text-nowrap">{{ $row->nama }}</td>
                                                    <td>{{ number_format((float)($m['jan'] ?? $m['JAN'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['feb'] ?? $m['FEB'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['mar'] ?? $m['MAR'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['apr'] ?? $m['APR'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['mei'] ?? $m['MEI'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['jun'] ?? $m['JUN'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['jul'] ?? $m['JUL'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['ags'] ?? $m['AGS'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['sept'] ?? $m['SEPT'] ?? $m['sep'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['okt'] ?? $m['OKT'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['nov'] ?? $m['NOV'] ?? 0), 0, ',', '.') }}</td>
                                                    <td>{{ number_format((float)($m['des'] ?? $m['DES'] ?? 0), 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-secondary">Data Deviasi RPD belum tersedia.</div>
                @endif

            <!-- TAB 5: PERINGKAT KL -->
            @elseif($page === 'peringkat_kl')
                <div class="text-center py-5">
                    <div class="d-inline-flex p-4 rounded-circle bg-warning bg-opacity-10 text-warning mb-3">
                        <i class="bi bi-trophy-fill" style="font-size: 4rem;"></i>
                    </div>
                    <h2 class="fw-bold mb-2">Peringkat Kementerian / Lembaga</h2>
                    <p class="text-secondary mb-4">Indikator Kinerja Pelaksanaan Anggaran (IKPA) Nasional</p>
                    <div class="display-1 fw-bolder text-warning">
                        #{{ $snapshot?->peringkat_kl ?: '55' }}
                    </div>
                    <div class="text-secondary mt-3">
                        Kementerian Desa dan Pembangunan Daerah Tertinggal
                    </div>
                </div>

            <!-- TAB DEFAULT: REALISASI BELANJA TABLES -->
            @else
                @if($realizations->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover table-custom align-middle">
                            <thead>
                                <tr>
                                    @if($realizations->first()->kode)
                                        <th style="width: 100px;">Kode</th>
                                    @endif
                                    <th>Nama / Unit</th>
                                    <th class="text-end">Pagu</th>
                                    <th class="text-end">Realisasi</th>
                                    <th class="text-end">Sisa</th>
                                    <th style="min-width: 160px;">Serapan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($realizations as $item)
                                    <tr>
                                        @if($item->kode)
                                            <td class="text-secondary font-monospace small">{{ $item->kode }}</td>
                                        @endif
                                        <td class="fw-semibold">{{ $item->nama }}</td>
                                        <td class="text-end">{{ formatRp($item->pagu) }}</td>
                                        <td class="text-end fw-bold text-success">{{ formatRp($item->realisasi) }}</td>
                                        <td class="text-end text-secondary">{{ formatRp($item->sisa) }}</td>
                                        <td>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span>{{ formatPct($item->persentase) }}</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar bg-success" style="width: {{ min(100, max(0, $item->persentase)) }}%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-secondary">Data realisasi belum tersedia untuk kategori ini.</div>
                @endif
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    function changeDate(date) {
        const url = new URL(window.location.href);
        url.searchParams.set('tanggal', date);
        window.location.href = url.toString();
    }
</script>
@endpush
@endsection
