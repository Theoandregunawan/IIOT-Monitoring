@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div><h4 class="mb-0">System</h4><small class="text-muted">Diagnostics</small></div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card card-table p-3">
      <h6>Server & DB</h6>
      <p>DB Connection: {!! $dbok ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">ERROR</span>' !!}</p>
      <p>Last data timestamp: {{ $last ? $last->ts : 'No data' }}</p>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card card-table p-3">
      <h6>Version</h6>
      <p>IIoT Compressor Monitoring v1.0</p>
      <p>Laravel: {{ app()->version() }}</p>
    </div>
  </div>
</div>
@endsection
