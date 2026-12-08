<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-4">
  <h1 class="h3 fw-bold mb-1" style="color:#123B72;">Profil Akun &amp; Riwayat Aktivitas</h1>
  <p class="text-muted small mb-4">Kelola data diri, ubah kata sandi, dan pantau aktivitas login/transaksi akun Anda.</p>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card card-clean p-4 mb-4">
        <h5 class="fw-bold mb-3">Data Akun</h5>
        <form action="<?= base_url('customer/profile') ?>" method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-bold">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" required value="<?= esc($user['name']) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Email</label>
            <input type="email" class="form-control bg-light" value="<?= esc($user['email']) ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Nomor HP</label>
            <input type="text" name="phone" class="form-control" required value="<?= esc($user['phone']) ?>">
          </div>
          <button type="submit" class="btn btn-tiketin">Simpan Profil</button>
        </form>
      </div>

      <div class="card card-clean p-4">
        <h5 class="fw-bold mb-3">Ubah Password</h5>
        <form action="<?= base_url('customer/profile/password') ?>" method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-bold">Password Saat Ini</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Password Baru</label>
            <input type="password" name="new_password" class="form-control" required minlength="6">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-outline-primary">Perbarui Password</button>
        </form>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card card-clean p-4">
        <h5 class="fw-bold mb-3">Riwayat Aktivitas Terbaru</h5>
        <div class="list-group list-group-flush">
          <?php if ($logs === []): ?>
            <div class="text-muted small py-3">Belum ada aktivitas tercatat.</div>
          <?php else: ?>
            <?php foreach ($logs as $log): ?>
              <div class="list-group-item px-0">
                <div class="d-flex justify-content-between">
                  <span class="badge bg-light text-dark border mono"><?= esc($log['activity']) ?></span>
                  <span class="small text-muted"><?= esc(tgl_indo($log['created_at'], true)) ?></span>
                </div>
                <div class="small mt-1"><?= esc($log['description']) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
