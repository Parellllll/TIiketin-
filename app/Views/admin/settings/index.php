<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card card-clean p-4">
      <h5 class="fw-bold mb-3" style="color:#123B72;">Konfigurasi Aplikasi TIKETIN</h5>
      <form action="<?= base_url('admin/settings') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label small fw-bold">Nama Aplikasi</label>
          <input type="text" name="app_name" class="form-control" value="<?= esc($settings['app_name'] ?? 'TIKETIN') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Biaya Admin Default (Rp)</label>
          <input type="number" name="admin_fee" class="form-control" value="<?= esc($settings['admin_fee'] ?? '5000') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Batas Waktu Pembayaran Booking (Menit)</label>
          <input type="number" name="booking_expiry_minutes" class="form-control" min="5" value="<?= esc($settings['booking_expiry_minutes'] ?? '15') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Informasi Rekening Bank (Transfer Manual)</label>
          <input type="text" name="bank_account_info" class="form-control" value="<?= esc($settings['bank_account_info'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Email Kontak Support</label>
          <input type="email" name="contact_email" class="form-control" value="<?= esc($settings['contact_email'] ?? 'support@tiketin.id') ?>">
        </div>
        <button type="submit" class="btn btn-tiketin w-100">Simpan Pengaturan</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card card-clean">
      <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold" style="color:#123B72;">Audit Log Aktivitas Sistem (NFR-015)</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th></tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td class="text-muted text-nowrap"><?= esc(tgl_indo($log['created_at'], true)) ?></td>
                <td class="fw-semibold"><?= esc($log['user_name'] ?: 'System') ?></td>
                <td><span class="badge bg-light text-dark border mono"><?= esc($log['activity']) ?></span></td>
                <td><?= esc($log['description']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
