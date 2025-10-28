@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="mb-0">Compressor #{{ $compressor }}</h4>
    <small class="text-muted">Unit detail & recent history</small>
  </div>
  <div>
    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    <a href="{{ route('export', ['compressor'=>$compressor]) }}" class="btn btn-sm btn-success">Export CSV</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-8">
    <div class="card card-table" style="height:360px;">
      <div class="card-body d-flex flex-column">
        <div id="compAlert" class="alert alert-warning d-none mb-2">Chart data empty or failed to load.</div>
        <canvas id="compChart" style="flex:1 1 auto; width:100%;"></canvas>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-table p-3">
      <h6>Latest</h6>
      @if($latest)
        <div style="font-size:22px;font-weight:700">{{ number_format($latest->pressure,2) }} bar</div>
        <div class="small text-muted">{{ $latest->ts }}</div>
        <div class="mt-2">
          @if($latest->status_cm==2) <span class="badge bg-danger">ALARM</span>
          @elseif($latest->status_cm==1) <span class="badge bg-warning text-dark">WARN</span>
          @else <span class="badge bg-success">NORMAL</span>
          @endif
        </div>
      @endif
    </div>
  </div>
</div>

<div class="card card-table">
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead class="table-light"><tr><th>ID</th><th>ts</th><th>Pressure</th><th>Status</th></tr></thead>
      <tbody id="compTableBody">
        @foreach($rows as $r)
        <tr class="{{ $r->status_cm==2 ? 'table-danger' : ($r->status_cm==1 ? 'table-warning' : '') }}">
          <td>{{ $r->id }}</td>
          <td>{{ $r->ts }}</td>
          <td>{{ number_format($r->pressure,2) }}</td>
          <td>
            @if($r->status_cm==2) <span class="badge bg-danger">ALARM</span>
            @elseif($r->status_cm==1) <span class="badge bg-warning text-dark">WARN</span>
            @else <span class="badge bg-success">NORMAL</span>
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
<script>
document.addEventListener('DOMContentLoaded', () => {
  const canvas = document.getElementById('compChart');
  const alertEl = document.getElementById('compAlert');
  const tableBody = document.getElementById('compTableBody');
  if (!canvas) return console.error('compChart canvas not found');

  const ctx = canvas.getContext('2d');
  let chart = null;

  function showAlert(show, msg = '') {
    if (!alertEl) return;
    alertEl.textContent = msg || 'Chart data empty or failed to load.';
    alertEl.classList.toggle('d-none', !show);
  }

  // fetch data for this compressor
  async function fetchCompressorData() {
    // use the API realtime route which accepts ?compressor=
    const url = '{{ route("api.realtime") }}?compressor={{ $compressor }}';
    try {
      const res = await fetch(url, { cache: 'no-store' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const json = await res.json();
      console.log('comp detail response', json);
      return json;
    } catch (err) {
      console.error('fetchCompressorData error', err);
      showAlert(true, 'Failed to load data (see console)');
      return [];
    }
  }

  // convert raw rows -> points suitable for Chart.js time axis
  function toPoints(rows) {
    return rows.map(r => {
      // try parsing different ts formats
      let dt = new Date(r.ts);
      if (isNaN(dt.getTime())) {
        // fallback e.g. "YYYY-MM-DD HH:MM:SS" -> replace space -> T
        dt = new Date(String(r.ts).replace(' ', 'T'));
      }
      return { x: dt, y: Number(r.pressure) };
    }).sort((a,b) => a.x - b.x);
  }

  function renderBarChart(points) {
    if (chart) chart.destroy();
    const dataset = {
      label: 'Pressure (bar)',
      data: points,
      backgroundColor: points.map(p => {
        // color by value (simple)
        if (p.y >= 6.2) return 'rgba(232,62,140,0.9)';
        if (p.y >= 6.0) return 'rgba(253,126,20,0.9)';
        return 'rgba(13,110,253,0.9)';
      }),
      borderColor: 'rgba(0,0,0,0.04)',
      borderWidth: 1,
      parsing: { xAxisKey: 'x', yAxisKey: 'y' }
    };

    chart = new Chart(ctx, {
      type: 'bar',
      data: { datasets: [dataset] },
      options: {
        maintainAspectRatio: false,
        scales: {
          x: {
            type: 'time',
            time: { unit: 'minute', tooltipFormat: 'yyyy-MM-dd HH:mm' },
            title: { display: true, text: 'Timestamp' }
          },
          y: {
            title: { display: true, text: 'Pressure (bar)' },
            beginAtZero: false
          }
        },
        plugins: { legend: { display: false } }
      }
    });
  }

  // update table (replace tbody rows)
  function updateTable(rows) {
    if (!tableBody) return;
    tableBody.innerHTML = '';
    // rows are ordered desc in controller; keep same order
    rows.forEach(r => {
      const tr = document.createElement('tr');
      tr.className = r.status_cm==2 ? 'table-danger' : (r.status_cm==1 ? 'table-warning' : '');
      tr.innerHTML = `<td>${r.id}</td>
                      <td>${r.ts}</td>
                      <td>${Number(r.pressure).toFixed(2)}</td>
                      <td>${r.status_cm==2?'<span class="badge bg-danger">ALARM</span>':(r.status_cm==1?'<span class="badge bg-warning text-dark">WARN</span>':'<span class="badge bg-success">NORMAL</span>')}</td>`;
      tableBody.appendChild(tr);
    });
  }

  // main load function
  async function load() {
    showAlert(false);
    const rows = await fetchCompressorData();
    if (!Array.isArray(rows) || rows.length === 0) {
      showAlert(true, 'No data for this compressor.');
      if (chart) { chart.destroy(); chart = null; }
      return;
    }

    // rows may come in asc order (controller returns asc after reverse). Ensure proper order
    // Convert to points
    const points = toPoints(rows);
    renderBarChart(points);

    // update table
    updateTable(rows);
  }

  // initial load + poll every 5s
  load();
  setInterval(load, 5000);
});
</script>
@endpush


