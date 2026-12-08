<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card card-clean p-4 p-md-5">
        <div class="text-center mb-4">
          <span class="tiketin-logo-badge mb-2" style="width:48px;height:48px;font-size:22px;"><i class="bi bi-ticket-perforated-fill"></i></span>
          <h1 class="h4 fw-bold mb-1" style="color:#123B72;">Masuk ke TIKETIN</h1>
          <p class="small text-muted mb-0">Akses pemesanan tiket, E-Ticket, atau Panel Pengelola</p>
        </div>

        <form action="<?= base_url('auth/login') ?>" method="post" id="loginForm">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label small fw-bold">Email</label>
            <input type="email" name="email" id="loginEmail" class="form-control" required value="<?= esc(old('email')) ?>" placeholder="nama@tiketin.id">
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between">
              <label class="form-label small fw-bold">Password</label>
              <a href="<?= base_url('forgot-password') ?>" class="small text-decoration-none">Lupa password?</a>
            </div>
            <input type="password" name="password" id="loginPassword" class="form-control" required placeholder="••••••••">
          </div>
          <button type="submit" class="btn btn-tiketin w-100 py-2 mb-3">Masuk</button>
        </form>

        <div class="border-top pt-3 mt-1">
          <div class="small text-muted text-center mb-2 fw-semibold">Isi Cepat Akun Demo (Sandi: <code>password123</code>):</div>
          <div class="row g-2">
            <div class="col-6"><button type="button" class="btn btn-sm btn-outline-primary w-100 demo-fill" data-email="customer@tiketin.id">Customer</button></div>
            <div class="col-6"><button type="button" class="btn btn-sm btn-outline-dark w-100 demo-fill" data-email="admin@tiketin.id">Super Admin</button></div>
            <div class="col-6"><button type="button" class="btn btn-sm btn-outline-secondary w-100 demo-fill" data-email="organizer@tiketin.id">Event Organizer</button></div>
            <div class="col-6"><button type="button" class="btn btn-sm btn-outline-warning text-dark w-100 demo-fill" data-email="officer@tiketin.id">Ticket Officer</button></div>
          </div>
        </div>

        <p class="small text-center text-muted mt-4 mb-0">
          Belum punya akun? <a href="<?= base_url('register') ?>" class="fw-bold text-decoration-none">Daftar Customer</a>
        </p>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.demo-fill').forEach((btn) => {
  btn.addEventListener('click', () => {
    document.getElementById('loginEmail').value = btn.dataset.email;
    document.getElementById('loginPassword').value = 'password123';
  });
});
</script>
<?= $this->endSection() ?>
