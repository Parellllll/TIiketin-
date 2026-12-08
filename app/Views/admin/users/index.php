<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
  <!-- Form Tambah User -->
  <div class="col-lg-4">
    <div class="card card-clean p-4 mb-4">
      <h5 class="fw-bold mb-3" style="color:#123B72;">Tambah Pengguna Baru (FR-005)</h5>
      <form action="<?= base_url('admin/users') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Nama Lengkap</label>
          <input type="text" name="name" class="form-control form-control-sm" required>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Email</label>
          <input type="email" name="email" class="form-control form-control-sm" required>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">No. HP</label>
          <input type="text" name="phone" class="form-control form-control-sm">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Role (RBAC)</label>
          <select name="role_id" class="form-select form-select-sm" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int) $r['id'] ?>"><?= esc($r['role_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Password</label>
          <input type="password" name="password" class="form-control form-control-sm" required minlength="6">
        </div>
        <button type="submit" class="btn btn-tiketin w-100 btn-sm py-2">Simpan Pengguna</button>
      </form>
    </div>

    <!-- Tugaskan Ticket Officer ke Acara -->
    <div class="card card-clean p-4">
      <h6 class="fw-bold mb-3" style="color:#123B72;">Penugasan Ticket Officer</h6>
      <form action="<?= base_url('admin/users/assign-officer') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Pilih Acara</label>
          <select name="event_id" class="form-select form-select-sm" required>
            <?php foreach ($events as $ev): ?>
              <option value="<?= (int) $ev['id'] ?>"><?= esc($ev['event_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Pilih Ticket Officer</label>
          <select name="officer_id" class="form-select form-select-sm" required>
            <?php foreach ($officers as $off): ?>
              <option value="<?= (int) $off['id'] ?>"><?= esc($off['name']) ?> (<?= esc($off['email']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-outline-primary btn-sm w-100">Tugaskan Officer</button>
      </form>
    </div>
  </div>

  <!-- Tabel Users & Penugasan -->
  <div class="col-lg-8">
    <div class="card card-clean mb-4">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold" style="color:#123B72;">Data Pengguna Sistem</h5>
        <form method="get" class="d-flex gap-2">
          <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Role</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= esc($r['slug']) ?>" <?= $roleFilter === $r['slug'] ? 'selected' : '' ?>><?= esc($r['role_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle datatable-init small">
            <thead class="table-light">
              <tr><th>Nama &amp; Email</th><th>Role</th><th>No. HP</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= esc($u['name']) ?></div>
                    <div class="text-muted"><?= esc($u['email']) ?></div>
                  </td>
                  <td><span class="badge bg-primary-subtle text-primary"><?= esc($u['role_name']) ?></span></td>
                  <td><?= esc($u['phone'] ?: '-') ?></td>
                  <td><?= status_badge($u['status']) ?></td>
                  <td class="text-end text-nowrap">
                    <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                      <form action="<?= base_url('admin/users/' . $u['id'] . '/toggle') ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Aktif/Nonaktif"><i class="bi bi-power"></i></button>
                      </form>
                      <form action="<?= base_url('admin/users/' . $u['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus akun pengguna ini?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    <?php else: ?>
                      <span class="small text-muted">Akun Anda</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card card-clean">
      <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold" style="color:#123B72;">Daftar Penugasan Event Officer (<code>event_officers</code>)</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
          <thead class="table-light"><tr><th>Acara</th><th>Officer</th><th>Ditugaskan</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($assignments as $a): ?>
              <tr>
                <td class="fw-semibold"><?= esc($a['event_name']) ?></td>
                <td><?= esc($a['officer_name']) ?> <span class="text-muted">(<?= esc($a['officer_email']) ?>)</span></td>
                <td class="text-muted"><?= esc(tgl_indo($a['assigned_at'], true)) ?></td>
                <td class="text-end">
                  <form action="<?= base_url('admin/users/remove-officer/' . $a['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0">Lepas</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
