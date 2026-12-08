<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 fw-bold" style="color:#123B72;">Manajemen Acara (FR-008 s.d. FR-015)</h5>
    <a href="<?= base_url('admin/events/create') ?>" class="btn btn-tiketin btn-sm">
      <i class="bi bi-plus-lg me-1"></i>Tambah Acara Baru
    </a>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle datatable-init">
        <thead class="table-light small">
          <tr>
            <th>Poster</th>
            <th>Nama Acara &amp; Lokasi</th>
            <th>Kategori</th>
            <th>Tanggal</th>
            <th>Kuota / Terjual</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody class="small">
          <?php foreach ($events as $ev): ?>
            <tr>
              <td><img src="<?= esc(poster_url($ev['poster'])) ?>" alt="Poster" style="width:68px;height:42px;object-fit:cover;border-radius:6px;"></td>
              <td>
                <div class="fw-bold"><?= esc($ev['event_name']) ?></div>
                <div class="text-muted"><?= esc($ev['venue']) ?> &bull; Org: <?= esc($ev['organizer_name']) ?></div>
              </td>
              <td><span class="badge bg-light text-dark border"><?= esc($ev['category_name']) ?></span></td>
              <td><?= esc(tgl_indo($ev['event_date'])) ?><div class="text-muted"><?= esc(substr($ev['start_time'], 0, 5)) ?> WIB</div></td>
              <td>
                <strong><?= (int) $ev['total_sold'] ?></strong> / <?= (int) $ev['total_quota'] ?>
                <div class="text-muted">Sisa <?= (int) $ev['total_available'] ?></div>
              </td>
              <td><?= status_badge($ev['status']) ?></td>
              <td class="text-end text-nowrap">
                <a href="<?= base_url('admin/tickets?event_id=' . $ev['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Kelola Tiket"><i class="bi bi-ticket-detailed"></i></a>
                <a href="<?= base_url('events/' . $ev['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Lihat Publik"><i class="bi bi-box-arrow-up-right"></i></a>
                <a href="<?= base_url('admin/events/' . $ev['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <form action="<?= base_url('admin/events/' . $ev['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan/hapus acara ini?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
