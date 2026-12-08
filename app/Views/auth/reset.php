<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card card-clean p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1" style="color:#123B72;">Atur Ulang Password</h1>
        <p class="small text-muted mb-4">Akun: <strong><?= esc($email) ?></strong></p>

        <form action="<?= base_url('auth/reset-password') ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= esc($token) ?>">
          <div class="mb-3">
            <label class="form-label small fw-bold">Password Baru</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <div class="mb-4">
            <label class="form-label small fw-bold">Konfirmasi Password Baru</label>
            <input type="password" name="password_confirm" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-tiketin w-100 py-2">Simpan Password Baru</button>
        </form>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
