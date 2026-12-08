<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card card-clean p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1" style="color:#123B72;">Lupa Password (FR-004)</h1>
        <p class="small text-muted mb-4">Masukkan email akun Anda untuk membuat tautan reset password.</p>

        <?php if (session()->getFlashdata('reset_link')): ?>
          <div class="alert alert-info small">
            <div class="fw-bold mb-1">Simulasi Email Reset Password:</div>
            <a href="<?= esc(session()->getFlashdata('reset_link')) ?>" class="text-break fw-semibold"><?= esc(session()->getFlashdata('reset_link')) ?></a>
          </div>
        <?php endif; ?>

        <form action="<?= base_url('auth/forgot-password') ?>" method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-bold">Email Terdaftar</label>
            <input type="email" name="email" class="form-control" required value="<?= esc(old('email')) ?>" placeholder="customer@tiketin.id">
          </div>
          <button type="submit" class="btn btn-tiketin w-100 py-2">Kirim Tautan Reset</button>
        </form>

        <div class="text-center mt-3">
          <a href="<?= base_url('login') ?>" class="small text-decoration-none">&larr; Kembali ke Login</a>
        </div>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
