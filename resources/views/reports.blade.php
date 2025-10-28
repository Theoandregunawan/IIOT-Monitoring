@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h4 class="mb-0">Reports</h4><small class="text-muted">Summary & export</small></div>
  <form method="GET" action="{{ route('reports') }}" class="d-flex gap-2">
    <input type="date" name="start" class="form-control form-control-sm">
    <input type="date" name="end" class="form-control form-control-sm">
    <button class="btn btn-sm btn-accent btn-outline-primary">Apply</button>
    <a href="{{ route('export') }}" class="btn btn-sm btn-success">Export CSV</a>
  </form>
</div>

<div class="card card-table mb-4">
  <div class="card-body" style="height:200px;">
    <canvas id="barChart"></canvas>
  </div>
</div>

<div class="card card-table">
  <div class="card-body table-responsive">
    <table class="table table-hover">
      <thead class="table-light"><tr><th>Compressor</th><th>Avg</th><th>Max</th><th>Min</th><th>Anomaly Count</th></tr></thead>
      <tbody>
        @foreach($summary as $s)
        <tr>
          <td>{{ $s->compressor_id }}</td>
          <td>{{ number_format($s->avg_pressure,2) }}</td>
          <td>{{ number_format($s->max_pressure,2) }}</td>
          <td>{{ number_format($s->min_pressure,2) }}</td>
          <td>{{ $s->anomaly_count }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const data = @json($summary);
const ctx = document.getElementById('barChart').getContext('2d');
new Chart(ctx, {
  type:'bar',
  data:{
    labels: data.map(d=>'Comp '+d.compressor_id),
    datasets:[{
      label:'Avg Pressure',
      data: data.map(d=>parseFloat(d.avg_pressure)),
      backgroundColor:['#3498db','#1abc9c','#f39c12'],
      barThickness: 28,
      maxBarThickness: 40,
      borderRadius: 6
    }]
  },
  options:{
    maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{ y:{ beginAtZero:true, title:{display:true,text:'Pressure (Bar)'}}, x:{ grid:{display:false} } }
  }
});
</script>
@endpush
