<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>IIoT Compressor Monitoring</title>

  <!-- Bootstrap + FontAwesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  <style>
    :root{
      --sidebar-width: 220px;   /* ubah jika mau lebar lain */
      --topbar-height: 0px;     /* kalau ada fixed topbar, set tinggi nya */
    }

    html,body{ height:100%; margin:0; padding:0; }

    /* Sidebar */
    #app-sidebar{
      position: fixed;
      top: 0;
      left: 0;
      width: var(--sidebar-width);
      min-width: var(--sidebar-width);
      height: 100vh;
      box-sizing: border-box;
      padding: 1rem;
      overflow-y: auto;
      z-index: 1045;
    }

    /* Main content offset agar tidak tertutup sidebar */
    .main-content {
      margin-left: var(--sidebar-width);
      padding: 20px;
      padding-top: calc(20px + var(--topbar-height));
      box-sizing: border-box;
      min-height: 100vh;
      background: #f7fafc;
    }

    /* Toggle button (tampil di layar kecil) */
    .sidebar-toggle-btn{
      border: 0;
      background: transparent;
      font-size: 1.1rem;
    }

    /* Backdrop untuk overlay mobile */
    #sidebar-backdrop{
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.4);
      z-index: 1040;
      transition: opacity .2s ease;
      opacity: 0;
    }

    /* Mobile behavior: sidebar di-transform keluar layar (overlay) */
    @media (max-width: 992px) {
      :root { --sidebar-width: 0px; } /* so .main-content margin-left = 0 */

      #app-sidebar {
        width: 250px; /* lebar overlay ketika terbuka */
        min-width: unset;
        transform: translateX(-100%);
        transition: transform .25s ease;
        height: 100vh;
      }
      #app-sidebar.open {
        transform: translateX(0);
      }

      #sidebar-backdrop.show {
        display: block;
        opacity: 1;
      }

      .main-content {
        margin-left: 0;
      }
    }

    /* kecilkan scrollbar agar rapi (opsional) */
    #app-sidebar::-webkit-scrollbar { width: 8px; }
    #app-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); border-radius: 4px; }
  </style>

  @stack('head')
</head>
<body>
  <div id="app">
    @include('partials.sidebar')

    <!-- backdrop untuk menutup sidebar pada device kecil -->
    <div id="sidebar-backdrop" onclick="closeSidebar()" aria-hidden="true"></div>

    <main class="main-content">
      <!-- button toggle untuk mobile -->
      <div class="d-lg-none mb-3">
        <button class="sidebar-toggle-btn" aria-label="Toggle sidebar" onclick="toggleSidebar()">
          <i class="fa fa-bars"></i> Menu
        </button>
      </div>

      <div class="container-fluid">
        @yield('content')
      </div>
    </main>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    function openSidebar(){
      if(!sidebar) return;
      sidebar.classList.add('open');
      backdrop.classList.add('show');
      // prevent body scroll when sidebar open on mobile
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar(){
      if(!sidebar) return;
      sidebar.classList.remove('open');
      backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }

    function toggleSidebar(){
      if(!sidebar) return;
      if(sidebar.classList.contains('open')) closeSidebar();
      else openSidebar();
    }

    // optional: close sidebar on escape key
    document.addEventListener('keydown', function(e){
      if(e.key === 'Escape') closeSidebar();
    });
  </script>

  @stack('scripts')
</body>
</html>

