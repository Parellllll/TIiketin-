<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<!-- KPI Row (PRD 9.4) -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card d-flex justify-content-between align-items-center">
      <div>
        <div class="small text-muted">Total Pendapatan (Paid)</div>
        <div class="h4 fw-bold mb-0 text-primary"><?= esc(rupiah($stats['total_revenue'])) ?></div>
        <div class="small text-success"><?= (int) $stats['paid_bookings'] ?> transaksi lunas</div>
      </div>
      <span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-cash-stack"></i></span>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card d-flex justify-content-between align-items-center">
      <div>
        <div class="small text-muted">Tiket Terjual / Kuota</div>
        <div class="h4 fw-bold mb-0"><?= (int) $stats['total_sold'] ?> <span class="fs-6 text-muted fw-normal">/ <?= (int) $stats['total_quota'] ?></span></div>
        <div class="small text-muted">Tersedia <?= (int) $stats['total_available'] ?> tiket</div>
      </div>
      <span class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-ticket-perforated"></i></span>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card d-flex justify-content-between align-items-center">
      <div>
        <div class="small text-muted">Total Acara</div>
        <div class="h4 fw-bold mb-0"><?= (int) $stats['total_events'] ?></div>
        <div class="small text-muted"><?= (int) $stats['pending_bookings'] ?> booking pending</div>
      </div>
      <span class="kpi-icon bg-info-subtle text-info"><i class="bi bi-calendar2-event"></i></span>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card d-flex justify-content-between align-items-center">
      <div>
        <div class="small text-muted">Rekap Check-In</div>
        <div class="h4 fw-bold mb-0 text-success"><?= (int) $stats['checked_in_count'] ?> <span class="fs-6 text-muted fw-normal">/ <?= (int) $stats['total_tickets'] ?></span></div>
        <div class="small text-muted">Kehadiran <?= esc($stats['checkin_rate']) ?>%</div>
      </div>
      <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-qr-code-scan"></i></span>
    </div>
  </div>
</div>

<!-- Chart & Popular Events -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card card-clean h-100">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold" style="color:#123B72;">Grafik Pendapatan Penjualan per Acara (Chart.js)</h6>
        <a href="<?= base_url('admin/reports') ?>" class="btn btn-sm btn-outline-primary">Buka Laporan</a>
      </div>
      <div class="card-body">
        <canvas id="revenueChart" height="120"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card card-clean h-100">
      <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold" style="color:#123B72;">Acara Populer</h6>
      </div>
      <div class="list-group list-group-flush">
        <?php foreach ($stats['popular_events'] as $ev): ?>
          <div class="list-group-item">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <div class="small fw-semibold"><?= esc($ev['event_name']) ?></div>
              <span class="badge bg-primary-subtle text-primary"><?= (int) $ev['total_sold'] ?> terjual</span>
            </div>
            <div class="small text-muted mt-1"><?= esc(tgl_indo($ev['event_date'])) ?> &bull; Sisa <?= (int) $ev['total_available'] ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Recent Transactions & Check-ins -->
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card card-clean">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold" style="color:#123B72;">Transaksi Terbaru</h6>
        <a href="<?= base_url('admin/bookings') ?>" class="small text-decoration-none">Lihat semua &rarr;</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr><th>Kode</th><th>Customer</th><th>Acara</th><th>Total</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($stats['recent_bookings'] as $b): ?>
              <tr>
                <td class="mono fw-bold"><a href="<?= base_url('admin/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td>
                <td><?= esc($b['customer_name']) ?></td>
                <td><?= esc(mb_strimwidth($b['event_name'], 0, 28, '...')) ?></td>
                <td class="fw-semibold"><?= esc(rupiah($b['total_amount'])) ?></td>
                <td><?= status_badge($b['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card card-clean">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold" style="color:#123B72;">Check-In Terbaru</h6>
        <a href="<?= base_url('admin/checkin') ?>" class="btn btn-sm btn-tiketin-accent">Scan QR</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if ($stats['recent_checkins'] === []): ?>
          <div class="p-4 text-center small text-muted">Belum ada check-in tercatat.</div>
        <?php else: ?>
          <?php foreach ($stats['recent_checkins'] as $c): ?>
            <div class="list-group-item small">
              <div class="d-flex justify-content-between">
                <strong class="mono"><?= esc($c['ticket_code']) ?></strong>
                <span class="text-muted"><?= esc(tgl_indo($c['checkin_time'], true)) ?></span>
              </div>
              <div><?= esc($c['attendee_name']) ?> &bull; <span class="text-muted"><?= esc($c['ticket_name']) ?></span></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
  const ctx = document.getElementById('revenueChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($stats['chart_labels']) ?>,
      datasets: [{
        label: 'Pendapatan Paid (Rp)',
        data: <?= json_encode($stats['chart_revenue']) ?>,
        backgroundColor: '#2563EB',
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID')
          }
        }
      }
    }
  });
})();
</script>
<?= $this->endSection() ?>
