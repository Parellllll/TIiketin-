<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1" style="color:#123B72;">Dashboard Customer</h1>
      <p class="text-muted small mb-0">Halo, <strong><?= esc(session()->get('user_name')) ?></strong>! Pantau pesanan dan E-Ticket Anda di sini.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('customer/tickets') ?>" class="btn btn-outline-primary"><i class="bi bi-qr-code me-1"></i>Tiket Saya (<?= count($tickets) ?>)</a>
      <a href="<?= base_url('events') ?>" class="btn btn-tiketin"><i class="bi bi-plus-circle me-1"></i>Pesan Tiket Baru</a>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-muted">Total Pemesanan</div>
          <div class="fs-3 fw-bold"><?= count($bookings) ?></div>
        </div>
        <span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-receipt"></i></span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-muted">Booking Lunas (Paid)</div>
          <div class="fs-3 fw-bold text-success"><?= (int) $paidCount ?></div>
        </div>
        <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card d-flex justify-content-between align-items-center">
        <div>
          <div class="small text-muted">Menunggu Pembayaran</div>
          <div class="fs-3 fw-bold text-warning"><?= (int) $pendingCount ?></div>
        </div>
        <span class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
      </div>
    </div>
  </div>

  <!-- Booking History Table (FR-035) -->
  <div class="card card-clean">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
      <h5 class="mb-0 fw-bold" style="color:#123B72;">Riwayat Pemesanan</h5>
      <a href="<?= base_url('customer/profile') ?>" class="small text-decoration-none">Kelola Profil &rarr;</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr class="small text-muted">
            <th>Kode Booking</th>
            <th>Acara</th>
            <th>Tanggal Booking</th>
            <th>Total</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($bookings === []): ?>
            <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada riwayat pemesanan. <a href="<?= base_url('events') ?>">Cari acara sekarang</a>.</td></tr>
          <?php else: ?>
            <?php foreach ($bookings as $b): ?>
              <tr>
                <td class="mono fw-bold"><?= esc($b['booking_code']) ?></td>
                <td>
                  <div class="fw-semibold"><?= esc($b['event_name']) ?></div>
                  <div class="small text-muted"><?= esc(tgl_indo($b['event_date'])) ?> &bull; <?= esc($b['venue']) ?></div>
                </td>
                <td class="small text-muted"><?= esc(tgl_indo($b['booking_date'], true)) ?></td>
                <td class="fw-bold"><?= esc(rupiah($b['total_amount'])) ?></td>
                <td><?= status_badge($b['status']) ?></td>
                <td class="text-end">
                  <a href="<?= base_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm <?= $b['status'] === 'Pending' ? 'btn-tiketin-accent' : 'btn-outline-primary' ?>">
                    <?= $b['status'] === 'Pending' ? 'Bayar Sekarang' : 'Detail / Tiket' ?>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
