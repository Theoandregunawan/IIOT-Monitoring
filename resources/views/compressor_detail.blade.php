@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Compressor #{{ $compressor ?? 'N/A' }}</h4>
        <small class="text-muted">Unit detail & recent history</small>
    </div>
    <div>
        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-secondary">Back</a>
        <a href="{{ route('reports.export', ['compressor' => $compressor ?? '']) }}" class="btn btn-sm btn-success">Export CSV</a>
    </div>
</div>

{{-- Latest Reading Card --}}
@if($latest ?? false)
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-table p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div style="font-size:13px;color:var(--muted)">Latest Pressure</div>
                    <div style="font-size:26px;font-weight:700">{{ number_format($latest->pressure, 2) }} bar</div>
                    <div style="font-size:12px;color:#6b7280">{{ $latest->ts }}</div>
                </div>
                <div class="text-end">
                    @if($latest->status_cm == 2)
                        <span class="badge bg-danger">ALARM</span>
                    @elseif($latest->status_cm == 1)
                        <span class="badge bg-warning text-dark">WARN</span>
                    @else
                        <span class="badge bg-success">NORMAL</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Chart Container --}}
<div class="card card-table mb-4">
    <div class="card-header bg-white">
        <strong>Pressure Trend History</strong>
    </div>
    <div class="card-body" style="height:320px;">
        <canvas id="detailChart"></canvas>
    </div>
</div>

{{-- Latest Readings Table --}}
<div class="card card-table">
    <div class="card-header bg-white">
        <strong>Recent Readings</strong>
    </div>
    <div class="table-responsive p-3">
        <table class="table table-sm">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>ts</th>
                    <th>Pressure</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows ?? [] as $r)
                <tr class="{{ $r->status_cm==2 ? 'table-danger' : ($r->status_cm==1 ? 'table-warning' : '') }}">
                    <td>{{ $r->id }}</td>
                    <td>{{ $r->ts }}</td>
                    <td>{{ number_format($r->pressure,2) }}</td>
                    <td>
                        @if($r->status_cm==2)
                        <span class="badge bg-danger">ALARM</span>
                        @elseif($r->status_cm==1)
                        <span class="badge bg-warning text-dark">WARN</span>
                        @else
                        <span class="badge bg-success">NORMAL</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
{{-- FINAL FIX: Memuat Date Adapter dan Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/date-fns@2.30.0/dist/date-fns.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ⚠️ Ambil ID dari variabel Blade PHP
    const compressorId = {{ $compressor ?? 'null' }}; 
    if (compressorId === null) {
        console.error('Compressor ID is missing.');
        return;
    }

    const ctx = document.getElementById('detailChart').getContext('2d');
    let chart = null;

    async function loadDetailData() {
        // Panggil API yang sudah kita perbaiki, memfilter berdasarkan ID
        const url = '{{ route("api.realtime") }}' + '?compressor=' + compressorId;
        
        const res = await fetch(url);
        if (!res.ok) {
            console.error('Failed to fetch detail data:', res.status, res.statusText);
            return;
        }
        
        const data = await res.json();
        
        if (data.length === 0) {
            console.warn(`No data found for Compressor #${compressorId}`);
            if (chart) chart.destroy();
            ctx.clearRect(0, 0, ctx.canvas.width, ctx.canvas.height);
            return;
        }
        
        // Map data untuk format Chart.js
        const chartData = data.map(d => ({ 
            // FINAL FIX: Menggunakan string mentah (d.ts) untuk parsing Date-Fns
            x: d.ts, 
            y: parseFloat(d.pressure) 
        }));

        const datasets = [{
            label: 'Pressure (Comp #' + compressorId + ')',
            data: chartData,
            borderColor: '#0d6efd', // Warna biru konsisten
            tension: 0.3,
            pointRadius: 2,
            borderWidth: 2,
            fill: false
        }];

        if (chart) chart.destroy();
        
        chart = new Chart(ctx, {
            type: 'line',
            data: { datasets },
            options: {
                parsing: false,
                normalized: true,
                scales: {
                    x: { 
                        type: 'time', 
                        time: { 
                            tooltipFormat: 'yyyy-MM-dd HH:mm', 
                            unit: 'minute' 
                        } 
                    },
                    y: { 
                        title: { display: true, text: 'Pressure (Bar)' },
                        beginAtZero: false 
                    }
                },
                plugins: { legend: { display: false } }, // Sembunyikan legenda karena hanya 1 garis
                maintainAspectRatio: false
            }
        });
    }

    // Panggil fungsi saat DOM dimuat dan setiap 5 detik
    loadDetailData();
    setInterval(loadDetailData, 5000);
});
</script>
@endpush