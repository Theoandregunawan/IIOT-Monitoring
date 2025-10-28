@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h4 class="mb-0">Anomaly & Alarm</h4><small class="text-muted">Detection & event log</small></div>
</div>

<div class="card mb-4 card-table">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div><strong>Scatter — Pressure vs Deviation</strong></div>
    <div class="d-flex gap-2">
      <select id="compressorSelect" class="form-select form-select-sm">
        <option value="all">All</option><option value="1">Compressor 1</option><option value="2">Compressor 2</option><option value="3">Compressor 3</option>
      </select>
      <form action="{{ route('export.anomaly') }}" method="GET" class="d-flex gap-2">
        <input type="date" name="start" class="form-control form-control-sm" required>
        <input type="date" name="end" class="form-control form-control-sm" required>
        <button class="btn btn-sm btn-success">Download Anomaly CSV</button>
      </form>
    </div>
  </div>
  <div class="card-body" style="height:320px;">
    <canvas id="scatterChart"></canvas>
  </div>
</div>

<div class="card card-table">
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead class="table-light"><tr><th>#</th><th>Comp</th><th>ts</th><th>Pressure</th><th>Dev</th><th>Score</th><th>Status</th></tr></thead>
      <tbody>
        @foreach($rows as $r)
        <tr class="{{ $r->status_cm==2 ? 'table-danger' : ($r->status_cm==1 ? 'table-warning' : '') }}">
          <td>{{ $r->id }}</td>
          <td>{{ $r->compressor_id }}</td>
          <td>{{ $r->ts }}</td>
          <td>{{ number_format($r->pressure,2) }}</td>
          <td>{{ number_format($r->dev ?? 0,3) }}</td>
          <td>{{ $r->anomaly_score ?? '-' }}</td>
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
  <div class="p-3 d-flex justify-content-end">
    {{ $rows->links() }}
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('scatterChart').getContext('2d');
  let chart;
  async function load(comp='all'){
    const res = await fetch('{{ route("api.anomaly_scatter") }}');
    const raw = await res.json();
    const filtered = comp==='all' ? raw : raw.filter(d=>d.compressor_id==comp);
    const normal = filtered.filter(d=>d.status_cm==0).map(d=>({x:d.pressure,y:d.dev}));
    const warn = filtered.filter(d=>d.status_cm==1).map(d=>({x:d.pressure,y:d.dev}));
    const alarm = filtered.filter(d=>d.status_cm==2).map(d=>({x:d.pressure,y:d.dev}));
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'scatter',
      data: { datasets:[
        {label:'Normal', data:normal, backgroundColor:'rgba(46,204,113,0.9)', pointRadius:5},
        {label:'Warning', data:warn, backgroundColor:'rgba(255,193,7,0.95)', pointRadius:6},
        {label:'Alarm', data:alarm, backgroundColor:'rgba(231,76,60,0.9)', pointRadius:7}
      ]},
      options:{ maintainAspectRatio:false, plugins:{legend:{position:'top'}}}
    });
  }
  document.getElementById('compressorSelect').addEventListener('change', e=> load(e.target.value));
  load();
});
</script>
@endpush
