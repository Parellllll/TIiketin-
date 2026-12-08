<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'TIKETIN — Online Ticket Booking System') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
  <?= $this->renderSection('head') ?>
</head>
<body class="d-flex flex-column min-vh-100">

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg sticky-top tiketin-navbar py-2">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold brand-font" href="<?= base_url('/') ?>" style="color:#123B72;">
        <span class="tiketin-logo-badge"><i class="bi bi-ticket-perforated-fill"></i></span>
        <span>TIKETIN</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="publicNav">
        <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">
          <li class="nav-item">
            <a class="nav-link fw-semibold <?= uri_string() === '' ? 'text-primary' : '' ?>" href="<?= base_url('/') ?>">Beranda</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold <?= str_starts_with(uri_string(), 'events') ? 'text-primary' : '' ?>" href="<?= base_url('events') ?>">Jelajah Acara</a>
          </li>
          <?php if (session()->get('user_id')): ?>
            <li class="nav-item">
              <a class="nav-link fw-semibold <?= str_starts_with(uri_string(), 'customer/tickets') ? 'text-primary' : '' ?>" href="<?= base_url('customer/tickets') ?>">Tiket Saya</a>
            </li>
            <li class="nav-item">
              <a class="nav-link fw-semibold <?= str_starts_with(uri_string(), 'customer/dashboard') ? 'text-primary' : '' ?>" href="<?= base_url('customer/dashboard') ?>">Riwayat</a>
            </li>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
          <?php if (session()->get('user_id')): ?>
            <?php $role = session()->get('role_slug'); ?>
            <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
              <a href="<?= base_url($role === 'organizer' ? 'organizer/dashboard' : 'admin/dashboard') ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-speedometer2 me-1"></i>Panel <?= esc(session()->get('role_name')) ?>
              </a>
            <?php elseif ($role === 'officer'): ?>
              <a href="<?= base_url('officer/checkin') ?>" class="btn btn-sm btn-tiketin-accent">
                <i class="bi bi-qr-code-scan me-1"></i>Scanner Check-In
              </a>
            <?php endif; ?>

            <div class="dropdown">
              <button class="btn btn-sm btn-tiketin dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i><?= esc(session()->get('user_name')) ?>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="px-3 py-2 small text-muted border-bottom">
                  <div class="fw-semibold text-dark"><?= esc(session()->get('user_name')) ?></div>
                  <div><?= esc(session()->get('role_name')) ?></div>
                </li>
                <li><a class="dropdown-item" href="<?= base_url('customer/dashboard') ?>"><i class="bi bi-bag-check me-2"></i>Pesanan Saya</a></li>
                <li><a class="dropdown-item" href="<?= base_url('customer/tickets') ?>"><i class="bi bi-qr-code me-2"></i>E-Ticket Saya</a></li>
                <li><a class="dropdown-item" href="<?= base_url('customer/profile') ?>"><i class="bi bi-person-gear me-2"></i>Profil &amp; Password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <form action="<?= base_url('logout') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                  </form>
                </li>
              </ul>
            </div>
          <?php else: ?>
            <a href="<?= base_url('login') ?>" class="btn btn-sm btn-outline-primary px-3 fw-semibold">Masuk</a>
            <a href="<?= base_url('register') ?>" class="btn btn-sm btn-tiketin px-3">Daftar</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <!-- Flash Alerts -->
  <?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || session()->getFlashdata('errors')): ?>
    <div class="container mt-3">
      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (is_array(session()->getFlashdata('errors'))): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <div class="fw-bold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i>Mohon periksa input berikut:</div>
          <ul class="mb-0 ps-3 small">
            <?php foreach (session()->getFlashdata('errors') as $err): ?>
              <li><?= esc($err) ?></li>
            <?php endforeach; ?>
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <main class="flex-grow-1">
    <?= $this->renderSection('content') ?>
  </main>

  <!-- Footer -->
  <footer class="mt-5 py-4 text-white-50" style="background:#0B264C;">
    <div class="container">
      <div class="row g-4 pb-3 border-bottom border-secondary border-opacity-25">
        <div class="col-lg-5">
          <div class="d-flex align-items-center gap-2 text-white fw-bold fs-5 brand-font mb-2">
            <span class="tiketin-logo-badge"><i class="bi bi-ticket-perforated-fill"></i></span>
            <span>TIKETIN</span>
          </div>
          <p class="small mb-0">
            Platform pemesanan dan pengelolaan tiket acara online berbasis <strong>CodeIgniter 4</strong> &amp; <strong>MySQL</strong>. Mendukung reservasi stok atomik, E-Ticket PDF, dan validasi QR Code.
          </p>
        </div>
        <div class="col-6 col-lg-3">
          <h6 class="text-white fw-bold mb-2">Kategori Acara</h6>
          <ul class="list-unstyled small d-flex flex-column gap-1 mb-0">
            <li><a href="<?= base_url('events?category=seminar-workshop') ?>" class="text-white-50 text-decoration-none">Seminar &amp; Workshop</a></li>
            <li><a href="<?= base_url('events?category=konser-pertunjukan') ?>" class="text-white-50 text-decoration-none">Konser &amp; Pertunjukan</a></li>
            <li><a href="<?= base_url('events?category=kegiatan-pendidikan') ?>" class="text-white-50 text-decoration-none">Kegiatan Pendidikan</a></li>
            <li><a href="<?= base_url('events?category=festival-pameran') ?>" class="text-white-50 text-decoration-none">Festival &amp; Pameran</a></li>
            <li><a href="<?= base_url('events?category=kegiatan-komunitas') ?>" class="text-white-50 text-decoration-none">Kegiatan Komunitas</a></li>
          </ul>
        </div>
        <div class="col-6 col-lg-4">
          <h6 class="text-white fw-bold mb-2">Akses Portal</h6>
          <ul class="list-unstyled small d-flex flex-column gap-1 mb-0">
            <li><a href="<?= base_url('login') ?>" class="text-white-50 text-decoration-none">Portal Customer / Login</a></li>
            <li><a href="<?= base_url('admin/dashboard') ?>" class="text-white-50 text-decoration-none">Panel Super Admin</a></li>
            <li><a href="<?= base_url('organizer/dashboard') ?>" class="text-white-50 text-decoration-none">Panel Event Organizer</a></li>
            <li><a href="<?= base_url('officer/checkin') ?>" class="text-white-50 text-decoration-none">Scanner Ticket Officer</a></li>
          </ul>
        </div>
      </div>
      <div class="d-flex justify-content-between flex-wrap gap-2 pt-3 small">
        <span>&copy; 2026 TIKETIN &mdash; Latihan Web Framework CodeIgniter 4 (PBKK).</span>
        <span>Built with CodeIgniter 4, Bootstrap 5, Dompdf &amp; PHP QR Code</span>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
