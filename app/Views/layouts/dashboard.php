<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Panel Manajemen — TIKETIN') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
  <?= $this->renderSection('head') ?>
</head>
<body>
  <?php
    $role = session()->get('role_slug');
    $uri  = uri_string();
    $isActive = static fn (string $prefix): string => str_starts_with($uri, $prefix) ? 'active' : '';
  ?>
  <div class="dashboard-shell">
    <!-- Sidebar -->
    <aside class="dashboard-sidebar p-3">
      <a href="<?= base_url('/') ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none px-2 pb-3 mb-2 border-bottom border-secondary border-opacity-25">
        <span class="tiketin-logo-badge"><i class="bi bi-ticket-perforated-fill"></i></span>
        <div>
          <div class="fw-bold brand-font fs-5 lh-1">TIKETIN</div>
          <small class="text-white-50" style="font-size:11px;"><?= esc(session()->get('role_name')) ?></small>
        </div>
      </a>

      <nav class="d-flex flex-column gap-1 flex-grow-1">
        <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
          <div class="sidebar-section-label">Ringkasan</div>
          <a href="<?= base_url($role === 'organizer' ? 'organizer/dashboard' : 'admin/dashboard') ?>" class="sidebar-nav-link <?= ($uri === 'admin/dashboard' || $uri === 'organizer/dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
          </a>

          <div class="sidebar-section-label">Acara &amp; Tiket</div>
          <?php if ($role === 'admin'): ?>
            <a href="<?= base_url('admin/categories') ?>" class="sidebar-nav-link <?= $isActive('admin/categories') ?>">
              <i class="bi bi-tags"></i> Kategori Acara
            </a>
          <?php endif; ?>
          <a href="<?= base_url('admin/events') ?>" class="sidebar-nav-link <?= $isActive('admin/events') ?>">
            <i class="bi bi-calendar-event"></i> Kelola Acara
          </a>
          <a href="<?= base_url('admin/tickets') ?>" class="sidebar-nav-link <?= $isActive('admin/tickets') ?>">
            <i class="bi bi-ticket-detailed"></i> Kategori Tiket &amp; Kuota
          </a>

          <div class="sidebar-section-label">Transaksi &amp; Validasi</div>
          <a href="<?= base_url('admin/bookings') ?>" class="sidebar-nav-link <?= $isActive('admin/bookings') ?>">
            <i class="bi bi-receipt"></i> Pemesanan (Bookings)
          </a>
          <a href="<?= base_url('admin/payments') ?>" class="sidebar-nav-link <?= $isActive('admin/payments') ?>">
            <i class="bi bi-credit-card-2-front"></i> Pembayaran
          </a>
          <a href="<?= base_url('admin/etickets') ?>" class="sidebar-nav-link <?= $isActive('admin/etickets') ?>">
            <i class="bi bi-qr-code"></i> E-Tickets
          </a>
          <a href="<?= base_url('admin/checkin') ?>" class="sidebar-nav-link <?= $isActive('admin/checkin') ?>">
            <i class="bi bi-qr-code-scan"></i> Validasi QR &amp; Check-In
          </a>
          <a href="<?= base_url('admin/reports') ?>" class="sidebar-nav-link <?= $isActive('admin/reports') ?>">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan (PDF / Excel)
          </a>
        <?php else: ?>
          <div class="sidebar-section-label">Ticket Officer</div>
          <a href="<?= base_url('officer/checkin') ?>" class="sidebar-nav-link <?= $isActive('officer/checkin') ?>">
            <i class="bi bi-qr-code-scan"></i> Validasi QR &amp; Check-In
          </a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
          <div class="sidebar-section-label">Administrasi</div>
          <a href="<?= base_url('admin/users') ?>" class="sidebar-nav-link <?= $isActive('admin/users') ?>">
            <i class="bi bi-people"></i> Pengguna &amp; Petugas
          </a>
          <a href="<?= base_url('admin/settings') ?>" class="sidebar-nav-link <?= $isActive('admin/settings') ?>">
            <i class="bi bi-gear"></i> Pengaturan &amp; Audit Log
          </a>
        <?php endif; ?>
      </nav>

      <div class="pt-3 mt-3 border-top border-secondary border-opacity-25 d-flex flex-column gap-2">
        <a href="<?= base_url('/') ?>" class="btn btn-sm btn-outline-light">
          <i class="bi bi-globe me-1"></i>Lihat Portal Publik
        </a>
        <form action="<?= base_url('logout') ?>" method="post">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger w-100">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
          </button>
        </form>
      </div>
    </aside>

    <!-- Main Area -->
    <div class="dashboard-main">
      <header class="dashboard-topbar d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h5 class="mb-0 fw-bold" style="color:#123B72;"><?= esc($title ?? 'Dashboard') ?></h5>
        </div>
        <div class="d-flex align-items-center gap-3">
          <span class="badge rounded-pill text-bg-light border">
            <i class="bi bi-person-badge me-1 text-primary"></i><?= esc(session()->get('user_name')) ?> (<?= esc(session()->get('role_name')) ?>)
          </span>
        </div>
      </header>

      <div class="p-4 flex-grow-1">
        <?php if (session()->getFlashdata('success')): ?>
          <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
          <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
        <?php if (is_array(session()->getFlashdata('errors'))): ?>
          <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <ul class="mb-0 ps-3 small">
              <?php foreach (session()->getFlashdata('errors') as $err): ?>
                <li><?= esc($err) ?></li>
              <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
  <script>
    $(function () {
      $('.datatable-init').DataTable({
        pageLength: 10,
        language: {
          search: 'Cari:',
          lengthMenu: 'Tampilkan _MENU_ data',
          info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
          emptyTable: 'Belum ada data tersedia',
          paginate: { previous: 'Prev', next: 'Next' }
        }
      });
    });
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
