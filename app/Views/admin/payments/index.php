<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold" style="color:#123B72;">Data &amp; Verifikasi Pembayaran</h5>
    <form method="get" class="d-flex gap-2">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <?php foreach (['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'] as $st): ?>
          <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle datatable-init small">
        <thead class="table-light">
          <tr><th>Referensi</th><th>Booking &amp; Acara</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Bukti / Waktu</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td class="mono fw-bold"><?= esc($p['payment_reference']) ?></td>
              <td>
                <div class="mono fw-semibold"><a href="<?= base_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></div>
                <div class="text-muted"><?= esc($p['customer_name']) ?> &bull; <?= esc(mb_strimwidth($p['event_name'], 0, 26, '...')) ?></div>
              </td>
              <td>
                <div><?= esc($p['payment_method']) ?></div>
                <?php if ($p['sender_name']): ?>
                  <div class="text-muted"><?= esc($p['sender_name']) ?> (<?= esc($p['sender_bank']) ?>)</div>
                <?php endif; ?>
              </td>
              <td class="fw-bold"><?= esc(rupiah($p['amount'])) ?></td>
              <td><?= status_badge($p['payment_status']) ?></td>
              <td>
                <?php if ($p['proof_file']): ?>
                  <a href="<?= base_url($p['proof_file']) ?>" target="_blank" class="btn btn-sm btn-outline-info py-0">Bukti</a>
                <?php else: ?>
                  <span class="text-muted"><?= esc($p['paid_at'] ? tgl_indo($p['paid_at'], true) : '-') ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <?php if ($p['payment_status'] === 'Pending'): ?>
                  <form action="<?= base_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                  </form>
                  <form action="<?= base_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                  </form>
                <?php else: ?>
                  <span class="text-muted small">Selesai</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
