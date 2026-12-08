<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
      <div class="card card-clean p-4 p-md-5">
        <div class="text-center mb-4">
          <h1 class="h4 fw-bold mb-1" style="color:#123B72;">Daftar Akun Customer</h1>
          <p class="small text-muted mb-0">Buat akun untuk memesan tiket dan menyimpan E-Ticket Anda</p>
        </div>

        <form action="<?= base_url('auth/register') ?>" method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-bold">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" required value="<?= esc(old('name')) ?>" placeholder="Contoh: Raka Pratama">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= esc(old('email')) ?>" placeholder="nama@email.com">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Nomor HP / WhatsApp</label>
            <input type="text" name="phone" class="form-control" required value="<?= esc(old('phone')) ?>" placeholder="08xxxxxxxxxx">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter">
          </div>
          <div class="mb-4">
            <label class="form-label small fw-bold">Konfirmasi Password</label>
            <input type="password" name="password_confirm" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-tiketin w-100 py-2">Buat Akun</button>
        </form>

        <p class="small text-center text-muted mt-4 mb-0">
          Sudah punya akun? <a href="<?= base_url('login') ?>" class="fw-bold text-decoration-none">Masuk sekarang</a>
        </p>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
