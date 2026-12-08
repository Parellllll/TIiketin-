<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="mb-3">
  <a href="<?= base_url('admin/bookings') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Daftar Booking</a>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-clean p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0 mono"><?= esc($booking['booking_code']) ?></h5>
        <?= status_badge($booking['status']) ?>
      </div>
      <dl class="row small mb-0">
        <dt class="col-4 text-muted">Acara</dt><dd class="col-8 fw-semibold"><?= esc($booking['event_name']) ?></dd>
        <dt class="col-4 text-muted">Pemesan</dt><dd class="col-8"><?= esc($booking['customer_name']) ?> (<?= esc($booking['customer_email']) ?>)</dd>
        <dt class="col-4 text-muted">No. HP</dt><dd class="col-8"><?= esc($booking['customer_phone']) ?></dd>
        <dt class="col-4 text-muted">Subtotal</dt><dd class="col-8"><?= esc(rupiah($booking['subtotal'])) ?></dd>
        <dt class="col-4 text-muted">Biaya Admin</dt><dd class="col-8"><?= esc(rupiah($booking['admin_fee'])) ?></dd>
        <dt class="col-4 text-muted">Total</dt><dd class="col-8 fw-bold text-primary fs-6"><?= esc(rupiah($booking['total_amount'])) ?></dd>
      </dl>
    </div>

    <div class="card card-clean p-4">
      <h6 class="fw-bold mb-3">Item Tiket</h6>
      <table class="table table-sm small mb-0">
        <thead><tr><th>Kategori</th><th>Qty</th><th>Harga Satuan</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= esc($it['ticket_name']) ?></td>
              <td><?= (int) $it['quantity'] ?></td>
              <td><?= esc(rupiah($it['unit_price'])) ?></td>
              <td class="text-end fw-semibold"><?= esc(rupiah($it['subtotal'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card card-clean p-4 mb-4">
      <h6 class="fw-bold mb-3">Riwayat Pembayaran</h6>
      <?php if ($payments === []): ?>
        <p class="small text-muted mb-0">Belum ada pembayaran.</p>
      <?php else: ?>
        <?php foreach ($payments as $p): ?>
          <div class="border rounded-3 p-3 mb-2 small">
            <div class="d-flex justify-content-between">
              <strong class="mono"><?= esc($p['payment_reference']) ?></strong>
              <?= status_badge($p['payment_status']) ?>
            </div>
            <div class="text-muted mt-1"><?= esc($p['payment_method']) ?> &bull; <strong><?= esc(rupiah($p['amount'])) ?></strong></div>
            <?php if ($p['sender_name']): ?>
              <div class="mt-1">Pengirim: <?= esc($p['sender_name']) ?> (<?= esc($p['sender_bank']) ?> - <?= esc($p['sender_account']) ?>)</div>
            <?php endif; ?>
            <?php if ($p['proof_file']): ?>
              <div class="mt-2"><a href="<?= base_url($p['proof_file']) ?>" target="_blank" class="btn btn-sm btn-outline-info">Lihat Bukti Transfer</a></div>
            <?php endif; ?>
            <?php if ($p['payment_status'] === 'Pending'): ?>
              <div class="mt-2 d-flex gap-2">
                <form action="<?= base_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="approve">
                  <button type="submit" class="btn btn-sm btn-success">Verifikasi Paid</button>
                </form>
                <form action="<?= base_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reject">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card card-clean p-4">
      <h6 class="fw-bold mb-3">E-Ticket Diterbitkan (<?= count($tickets) ?>)</h6>
      <?php if ($tickets === []): ?>
        <p class="small text-muted mb-0">E-Ticket belum diterbitkan.</p>
      <?php else: ?>
        <div class="list-group list-group-flush small">
          <?php foreach ($tickets as $t): ?>
            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
              <div>
                <div class="mono fw-bold"><?= esc($t['ticket_code']) ?> <?= status_badge($t['status']) ?></div>
                <div class="text-muted"><?= esc($t['attendee_name']) ?> &bull; <?= esc($t['ticket_name']) ?></div>
              </div>
              <a href="<?= base_url('admin/etickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank" class="btn btn-sm btn-outline-primary">PDF</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
