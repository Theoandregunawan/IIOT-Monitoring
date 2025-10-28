@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Dashboard</h4>
    <small class="text-muted">Realtime monitoring overview</small>
  </div>
</div>

{{-- Filter dan dropdown --}}
<div class="card card-table mb-4 p-3">
  <div class="row g-3 align-items-end">
    <div class="col-md-3">
      <label for="startDate" class="form-label small mb-1 text-muted">Start Date</label>
      <input type="date" id="startDate" class="form-control form-control-sm">
    </div>
    <div class="col-md-3">
      <label for="endDate" class="form-label small mb-1 text-muted">End Date</label>
      <input type="date" id="endDate" class="form-control form-control-sm">
    </div>
    <div class="col-md-3">
      <label for="dashCompressor" class="form-label small mb-1 text-muted">Select Compressor</label>
      <select id="dashCompressor" class="form-select form-select-sm">
        <option value="all">All Compressors</option>
        <option value="1">Compressor 1</option>
        <option value="2">Compressor 2</option>
        <option value="3">Compressor 3</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button id="filterBtn" class="btn btn-success btn-sm w-100">Apply Filter</button>
      <button id="resetBtn" class="btn btn-outline-secondary btn-sm w-100">Reset</button>
    </div>
  </div>
</div>

{{-- Summary cards --}}
<div class="row g-3 mb-4">
  @foreach($latest as $c)
    <div class="col-md-4">
      <div class="card card-table p-3">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div style="font-size:13px;color:var(--muted)">Compressor {{ $c->compressor_id ?? '-' }}</div>
            <div style="font-size:26px;font-weight:700">{{ number_format($c->pressure ?? 0, 2) }} bar</div>
            <div style="font-size:12px;color:#6b7280">{{ $c->ts ?? '-' }}</div>
          </div>
          <div class="text-end">
            @if(($c->status_cm ?? 0) == 2)
              <span class="badge bg-danger">ALARM</span>
            @elseif(($c->status_cm ?? 0) == 1)
              <span class="badge bg-warning text-dark">WARN</span>
            @else
              <span class="badge bg-success">NORMAL</span>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endforeach
</div>

{{-- Realtime chart --}}
<div class="card card-table mb-4">
  <div class="card-header bg-white">
    <strong>Realtime Pressure Trends</strong>
    <div class="small text-muted">Auto-refresh every 5s (filtered by date)</div>
  </div>

  <div class="card-body" style="height:340px; position: relative;">
    <div id="chartAlert" class="alert alert-warning d-none mb-2" role="alert">
      Chart data empty or failed to load. Check console/network.
    </div>
    <canvas id="pressureChart" style="max-height:100%;"></canvas>
  </div>
</div>

{{-- Latest table --}}
<div class="card card-table">
  <div class="card-header bg-white">
    <strong>Latest Readings</strong>
  </div>
  <div class="table-responsive p-3">
    <table class="table table-sm">
      <thead class="table-light"><tr><th>#</th><th>Comp</th><th>Timestamp</th><th>Pressure</th><th>Status</th></tr></thead>
      <tbody id="latestBody">
        @foreach($rows as $index => $r)
          <tr class="{{ ($r->status_cm ?? 0) == 2 ? 'table-danger' : (($r->status_cm ?? 0) == 1 ? 'table-warning' : '') }}">
            <td>{{ $r->id ?? $index + 1 }}</td>
            <td>{{ $r->compressor_id ?? '-' }}</td>
            <td>{{ $r->ts ?? '-' }}</td>
            <td>{{ number_format($r->pressure ?? 0, 2) }}</td>
            <td>
              @if(($r->status_cm ?? 0) == 2)
                <span class="badge bg-danger">ALARM</span>
              @elseif(($r->status_cm ?? 0) == 1)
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
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('pressureChart')?.getContext('2d');
  if (!ctx) return console.error('Canvas not found!');
  const alertEl = document.getElementById('chartAlert');
  let chart = null;

  function showAlert(visible, msg='') {
    alertEl.textContent = msg || 'Chart data empty or failed to load.';
    alertEl.classList.toggle('d-none', !visible);
  }

  async function fetchRealtime(compressor='all', start='', end='') {
    let url = '{{ route("api.realtime") }}?';
    if (compressor && compressor !== 'all') url += `compressor=${compressor}&`;
    if (start) url += `start=${start}&`;
    if (end) url += `end=${end}`;
    try {
      const res = await fetch(url, { cache:'no-store' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return await res.json();
    } catch (err) {
      console.error('fetchRealtime error:', err);
      showAlert(true, 'Failed to load chart data. Check connection.');
      return [];
    }
  }

  function buildDatasets(raw) {
    if (!Array.isArray(raw)) return [];
    const groups = {};
    raw.forEach(d => {
      const cid = d.compressor_id ?? 'N/A';
      if (!groups[cid]) groups[cid] = [];
      let dt = new Date(d.ts);
      if (isNaN(dt.getTime())) dt = new Date(String(d.ts).replace(' ', 'T'));
      groups[cid].push({ x: dt, y: Number(d.pressure ?? 0) });
    });

    const colors = ['#0d6efd','#fd7e14','#20c997','#6f42c1'];
    return Object.keys(groups).map((cid, idx) => ({
      label: 'Comp ' + cid,
      data: groups[cid].sort((a,b)=>a.x-b.x),
      borderColor: colors[idx % colors.length],
      tension: 0.25,
      fill: false,
      pointRadius: 1.8,
      borderWidth: 2
    }));
  }

  async function load() {
    showAlert(false);
    const comp = document.getElementById('dashCompressor').value;
    const start = document.getElementById('startDate').value;
    const end = document.getElementById('endDate').value;

    const raw = await fetchRealtime(comp, start, end);
    if (!raw || raw.length === 0) {
      showAlert(true, 'No data found for selected range.');
      if (chart) { chart.destroy(); chart = null; }
      return;
    }

    const datasets = buildDatasets(raw);
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'line',
      data: { datasets },
      options: {
        maintainAspectRatio: false,
        parsing: false,
        scales: {
          x: {
            type: 'time',
            time: { unit: 'minute', displayFormats: { minute: 'HH:mm' } },
            title: { display: true, text: 'Timestamp' }
          },
          y: { title: { display: true, text: 'Pressure (bar)' } }
        },
        plugins: {
          legend: { position: 'top' },
          tooltip: { mode: 'nearest', intersect: false }
        }
      }
    });

    const tbody = document.getElementById('latestBody');
    tbody.innerHTML = '';
    raw.slice().reverse().slice(0, 120).forEach((r, i) => {
      const tr = document.createElement('tr');
      tr.className = r.status_cm == 2 ? 'table-danger' : (r.status_cm == 1 ? 'table-warning' : '');
      tr.innerHTML = `
        <td>${r.id ?? (i + 1)}</td>
        <td>${r.compressor_id ?? '-'}</td>
        <td>${r.ts ?? '-'}</td>
        <td>${Number(r.pressure ?? 0).toFixed(2)}</td>
        <td>${
          r.status_cm == 2
            ? '<span class="badge bg-danger">ALARM</span>'
            : (r.status_cm == 1
              ? '<span class="badge bg-warning text-dark">WARN</span>'
              : '<span class="badge bg-success">NORMAL</span>')
        }</td>`;
      tbody.appendChild(tr);
    });
  }

  // Button handlers
  document.getElementById('filterBtn')?.addEventListener('click', load);
  document.getElementById('resetBtn')?.addEventListener('click', () => {
    document.getElementById('startDate').value = '';
    document.getElementById('endDate').value = '';
    document.getElementById('dashCompressor').value = 'all';
    load();
  });
  document.getElementById('dashCompressor')?.addEventListener('change', load);

  // Initial load + auto refresh
  load();
  setInterval(load, 5000);
});
</script>
@endpush
