<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php $isEdit = !empty($event); ?>
<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-bold" style="color:#123B72;"><?= $isEdit ? 'Edit Acara' : 'Tambah Acara Baru' ?></h5>
    <a href="<?= base_url('admin/events') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
  </div>
  <div class="card-body">
    <form action="<?= $isEdit ? base_url('admin/events/' . $event['id'] . '/update') : base_url('admin/events') ?>" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label small fw-bold">Nama Acara <span class="text-danger">*</span></label>
          <input type="text" name="event_name" class="form-control" required value="<?= esc(old('event_name', $event['event_name'] ?? '')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-bold">Kategori Acara <span class="text-danger">*</span></label>
          <select name="category_id" class="form-select" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= (int) old('category_id', $event['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= esc($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-bold">Tanggal Acara <span class="text-danger">*</span></label>
          <input type="date" name="event_date" class="form-control" required value="<?= esc(old('event_date', $event['event_date'] ?? date('Y-m-d', strtotime('+14 days')))) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-bold">Jam Mulai <span class="text-danger">*</span></label>
          <input type="time" name="start_time" class="form-control" required value="<?= esc(old('start_time', substr($event['start_time'] ?? '09:00', 0, 5))) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-bold">Jam Selesai <span class="text-danger">*</span></label>
          <input type="time" name="end_time" class="form-control" required value="<?= esc(old('end_time', substr($event['end_time'] ?? '17:00', 0, 5))) ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-bold">Nama Lokasi / Venue <span class="text-danger">*</span></label>
          <input type="text" name="venue" class="form-control" required value="<?= esc(old('venue', $event['venue'] ?? '')) ?>" placeholder="Contoh: Graha Sepuluh Nopember">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-bold">Alamat Lengkap</label>
          <input type="text" name="address" class="form-control" value="<?= esc(old('address', $event['address'] ?? '')) ?>">
        </div>

        <div class="col-md-12">
          <label class="form-label small fw-bold">Deskripsi Acara</label>
          <textarea name="description" class="form-control" rows="4"><?= esc(old('description', $event['description'] ?? '')) ?></textarea>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-bold">Status Publikasi</label>
          <select name="status" class="form-select">
            <?php foreach (['published' => 'Published (Tampil Publik)', 'draft' => 'Draft', 'archived' => 'Archived'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= old('status', $event['status'] ?? 'published') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if (session()->get('role_slug') === 'admin'): ?>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Event Organizer</label>
            <select name="organizer_id" class="form-select">
              <?php foreach ($organizers as $org): ?>
                <option value="<?= (int) $org['id'] ?>" <?= (int) old('organizer_id', $event['organizer_id'] ?? session()->get('user_id')) === (int) $org['id'] ? 'selected' : '' ?>>
                  <?= esc($org['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="col-md-4">
          <label class="form-label small fw-bold">Poster Acara (JPG/PNG/WebP, maks 2MB)</label>
          <input type="file" name="poster" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatured" <?= old('is_featured', $event['is_featured'] ?? 0) ? 'checked' : '' ?>>
            <label class="form-check-label small fw-semibold" for="isFeatured">Tampilkan sebagai Acara Populer / Unggulan di Homepage</label>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-tiketin px-4"><i class="bi bi-save me-1"></i>Simpan Acara</button>
        <a href="<?= base_url('admin/events') ?>" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
<?= $this->endSection() ?>
