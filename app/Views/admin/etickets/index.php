<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold" style="color:#123B72;">Daftar E-Tickets</h5>
    <form method="get">
      <select name="event_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Acara</option>
        <?php foreach ($events as $ev): ?>
          <option value="<?= (int) $ev['id'] ?>" <?= (int) $filterEventId === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle datatable-init small">
        <thead class="table-light">
          <tr><th>Kode Tiket</th><th>Booking</th><th>Acara &amp; Kategori</th><th>Peserta</th><th>QR Token</th><th>Status</th><th class="text-end">PDF</th></tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $t): ?>
            <tr>
              <td class="mono fw-bold"><?= esc($t['ticket_code']) ?></td>
              <td class="mono"><a href="<?= base_url('admin/bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></td>
              <td>
                <div class="fw-semibold"><?= esc(mb_strimwidth($t['event_name'], 0, 30, '...')) ?></div>
                <div class="text-muted"><?= esc($t['ticket_name']) ?></div>
              </td>
              <td>
                <div><?= esc($t['attendee_name']) ?></div>
                <div class="text-muted"><?= esc($t['attendee_email']) ?></div>
              </td>
              <td class="mono text-muted" style="font-size:11px;"><?= esc(substr($t['qr_token'], 0, 14)) ?>...</td>
              <td><?= status_badge($t['status']) ?></td>
              <td class="text-end">
                <a href="<?= base_url('admin/etickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-file-earmark-pdf"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
