<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="row g-4">
  <!-- Form Tambah Kategori Tiket -->
  <div class="col-lg-4">
    <div class="card card-clean p-4">
      <h5 class="fw-bold mb-3" style="color:#123B72;">Tambah Kategori Tiket</h5>
      <form action="<?= base_url('admin/tickets') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Acara <span class="text-danger">*</span></label>
          <select name="event_id" class="form-select form-select-sm" required>
            <?php foreach ($events as $ev): ?>
              <option value="<?= (int) $ev['id'] ?>" <?= (int) $filterEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                <?= esc($ev['event_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Nama Kategori Tiket <span class="text-danger">*</span></label>
          <input type="text" name="ticket_name" class="form-control form-control-sm" required placeholder="Early Bird / Regular / VIP">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Deskripsi Singkat</label>
          <input type="text" name="description" class="form-control form-control-sm" placeholder="Fasilitas tiket...">
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label small fw-bold">Harga (Rp)</label>
            <input type="number" name="price" class="form-control form-control-sm" min="0" value="150000" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-bold">Kuota</label>
            <input type="number" name="quota" class="form-control form-control-sm" min="1" value="100" required>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Maks. Beli / Transaksi</label>
          <input type="number" name="max_per_order" class="form-control form-control-sm" min="1" value="5" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-bold">Mulai Jual</label>
            <input type="datetime-local" name="sale_start" class="form-control form-control-sm">
          </div>
          <div class="col-6">
            <label class="form-label small fw-bold">Tutup Jual</label>
            <input type="datetime-local" name="sale_end" class="form-control form-control-sm">
          </div>
        </div>
        <button type="submit" class="btn btn-tiketin w-100">Simpan Kategori Tiket</button>
      </form>
    </div>
  </div>

  <!-- Tabel Kategori Tiket -->
  <div class="col-lg-8">
    <div class="card card-clean">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold" style="color:#123B72;">Daftar Kategori Tiket &amp; Kuota</h5>
        <form method="get" class="d-flex gap-2">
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
              <tr><th>Acara &amp; Tiket</th><th>Harga</th><th>Kuota</th><th>Reserved</th><th>Sold</th><th>Avail</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
              <?php foreach ($tickets as $tc): ?>
                <?php $avail = \App\Models\TicketCategoryModel::availableQty($tc); ?>
                <tr>
                  <td>
                    <div class="fw-bold"><?= esc($tc['ticket_name']) ?></div>
                    <div class="text-muted"><?= esc(mb_strimwidth($tc['event_name'], 0, 32, '...')) ?></div>
                  </td>
                  <td class="fw-semibold"><?= esc(rupiah($tc['price'])) ?></td>
                  <td><?= (int) $tc['quota'] ?></td>
                  <td><span class="badge bg-warning-subtle text-warning-emphasis"><?= (int) $tc['reserved_qty'] ?></span></td>
                  <td><span class="badge bg-success-subtle text-success"><?= (int) $tc['sold_qty'] ?></span></td>
                  <td><strong><?= $avail ?></strong></td>
                  <td><?= status_badge($tc['status']) ?></td>
                  <td class="text-end text-nowrap">
                    <form action="<?= base_url('admin/tickets/' . $tc['id'] . '/toggle') ?>" method="post" class="d-inline">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-outline-secondary" title="Aktif/Nonaktif"><i class="bi bi-power"></i></button>
                    </form>
                    <form action="<?= base_url('admin/tickets/' . $tc['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori tiket?');">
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
</div>
<?= $this->endSection() ?>
