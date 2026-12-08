<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card card-clean p-4">
      <h5 class="fw-bold mb-3" style="color:#123B72;">Tambah Kategori Acara</h5>
      <form action="<?= base_url('admin/categories') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label small fw-bold">Nama Kategori <span class="text-danger">*</span></label>
          <input type="text" name="category_name" class="form-control" required placeholder="Contoh: Olahraga & Lari">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Class Bootstrap Icon</label>
          <input type="text" name="icon" class="form-control mono" value="bi-calendar-event" placeholder="bi-music-note-beamed">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Deskripsi</label>
          <textarea name="description" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-tiketin w-100">Tambah Kategori</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card card-clean">
      <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold" style="color:#123B72;">Daftar Kategori Acara</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr><th>Ikon</th><th>Nama Kategori</th><th>Slug</th><th>Deskripsi</th><th class="text-end">Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td><span class="badge bg-primary-subtle text-primary p-2"><i class="bi <?= esc($cat['icon']) ?> fs-6"></i></span></td>
                <td class="fw-bold"><?= esc($cat['category_name']) ?></td>
                <td class="mono text-muted"><?= esc($cat['slug']) ?></td>
                <td class="text-muted"><?= esc($cat['description']) ?></td>
                <td class="text-end">
                  <form action="<?= base_url('admin/categories/' . $cat['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus kategori ini?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
