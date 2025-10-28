<nav id="app-sidebar" class="bg-dark text-white">
  <h5 class="mb-4 text-center">IIoT Monitoring</h5>

  <ul class="nav flex-column">
    <li class="nav-item mb-2">
      <a href="{{ route('dashboard') }}" class="nav-link text-white">
        <i class="fa fa-tachometer-alt me-2"></i> Dashboard
      </a>
    </li>

    <li class="nav-item mb-2">
      <a href="{{ route('anomaly') }}" class="nav-link text-white">
        <i class="fa fa-exclamation-triangle me-2"></i> Anomaly
      </a>
    </li>

    <li class="nav-item mt-4">
      <a href="{{ route('generate.dummy') }}" class="nav-link text-white small">
        <i class="fa fa-flask me-2"></i> Generate Dummy (demo)
      </a>
    </li>
  </ul>

  <!-- footer kecil di sidebar (opsional) -->
  <div class="position-absolute text-center w-100" style="bottom:12px; left:0;">
    <small class="text-muted">v1.0</small>
  </div>
</nav>
