@extends('layouts.app')

@section('title', 'Kelola & Input Data - RokuONE')

@section('content')
<div class="row g-4">
    <!-- Form Upload / Input -->
    <div class="col-12 col-lg-5">
        <div class="card card-custom p-4 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-cloud-arrow-up-fill text-primary fs-3"></i>
                <div>
                    <h5 class="fw-bold mb-0">Unggah / Input Data Baru</h5>
                    <small class="text-secondary">Impor data Excel MyIntress atau JSON</small>
                </div>
            </div>

            <form action="{{ route('import.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="snapshot_date" class="form-label small fw-semibold">Tanggal Snapshot Data <span class="text-danger">*</span></label>
                    <input type="date" class="form-control @error('snapshot_date') is-invalid @enderror" id="snapshot_date" name="snapshot_date" value="{{ old('snapshot_date', date('Y-m-d')) }}" required>
                    <div class="form-text small">Tanggal data yang tertera pada laporan keuangan.</div>
                </div>

                <div class="mb-3">
                    <label for="period" class="form-label small fw-semibold">Periode Bulan</label>
                    <input type="text" class="form-control" id="period" name="period" value="{{ old('period', 'September') }}" placeholder="Contoh: September">
                </div>

                <div class="mb-3">
                    <label for="file" class="form-label small fw-semibold">Pilih File (Excel .xlsx atau JSON .json)</label>
                    <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".xlsx,.json">
                    <div class="form-text small">Mendukung file ekspor MyIntress / RPD atau snapshot JSON sebelumnya.</div>
                </div>

                <div class="mb-3">
                    <label for="peringkat_kl" class="form-label small fw-semibold">Peringkat KL (Opsional)</label>
                    <input type="number" class="form-control" id="peringkat_kl" name="peringkat_kl" value="{{ old('peringkat_kl', '55') }}" placeholder="55">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Simpan & Perbarui Database
                </button>
            </form>
        </div>
    </div>

    <!-- Riwayat Snapshot yang Ada -->
    <div class="col-12 col-lg-7">
        <div class="card card-custom p-4 shadow-sm">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-database-check text-success fs-3"></i>
                    <div>
                        <h5 class="fw-bold mb-0">Daftar Snapshot Tersimpan di SQLite</h5>
                        <small class="text-secondary">Semua periode yang dapat dilihat di dashboard</small>
                    </div>
                </div>
                <span class="badge bg-secondary">{{ $snapshots->count() }} Snapshot</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Periode</th>
                            <th>Pagu / Realisasi</th>
                            <th>Diinput Oleh</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($snapshots as $snap)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $snap->snapshot_date }}</div>
                                    <span class="badge bg-warning-subtle text-warning border" style="font-size: 0.65rem;">
                                        Rank #{{ $snap->peringkat_kl ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ $snap->period ?? '-' }}</td>
                                <td class="small">
                                    <div>Pagu: {{ formatRp($snap->summary_pagu) }}</div>
                                    <div class="text-success fw-semibold">Real: {{ formatRp($snap->summary_realisasi) }} ({{ number_format($snap->summary_persentase, 2) }}%)</div>
                                </td>
                                <td class="small">
                                    <span class="badge bg-secondary-subtle text-secondary">{{ $snap->creator?->name ?? 'System' }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('dashboard', ['tanggal' => $snap->snapshot_date]) }}" class="btn btn-outline-primary" title="Lihat di Dashboard">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if(Auth::user()->isAdmin())
                                            <form action="{{ route('import.destroy', $snap->id) }}" method="POST" onsubmit="return confirm('Hapus snapshot tanggal {{ $snap->snapshot_date }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary">
                                    Belum ada data snapshot tersimpan di database.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
