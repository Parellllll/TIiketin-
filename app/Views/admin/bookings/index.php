<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold" style="color:#123B72;">Data Pemesanan (Bookings)</h5>
    <div class="d-flex gap-2 flex-wrap">
      <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Status</option>
          <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $st): ?>
            <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <select name="event_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">Semua Acara</option>
          <?php foreach ($events as $ev): ?>
            <option value="<?= (int) $ev['id'] ?>" <?= (int) $filterEventId === (int) $ev['id'] ? 'selected' : '' ?>><?= esc(mb_strimwidth($ev['event_name'], 0, 28, '...')) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <form action="<?= base_url('admin/bookings/release-expired') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-outline-warning text-dark">
          <i class="bi bi-arrow-repeat me-1"></i>Lepas Stok Expired
        </button>
      </form>
    </div>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle datatable-init small">
        <thead class="table-light">
          <tr><th>Kode Booking</th><th>Pemesan</th><th>Acara</th><th>Tanggal</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td class="mono fw-bold"><?= esc($b['booking_code']) ?></td>
              <td>
                <div class="fw-semibold"><?= esc($b['customer_name']) ?></div>
                <div class="text-muted"><?= esc($b['customer_email']) ?></div>
              </td>
              <td><?= esc($b['event_name']) ?></td>
              <td><?= esc(tgl_indo($b['booking_date'], true)) ?></td>
              <td class="fw-bold"><?= esc(rupiah($b['total_amount'])) ?></td>
              <td><?= status_badge($b['status']) ?></td>
              <td class="text-end">
                <a href="<?= base_url('admin/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
