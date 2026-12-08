<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-4 bg-white border-bottom">
  <div class="container">
    <h1 class="h3 fw-bold mb-1" style="color:#123B72;">Jelajah Acara</h1>
    <p class="text-muted small mb-3">Cari seminar, konser, kegiatan pendidikan, festival, atau acara komunitas</p>

    <form action="<?= base_url('events') ?>" method="get" class="row g-2">
      <div class="col-md-5">
        <input type="text" name="q" value="<?= esc($keyword) ?>" class="form-control" placeholder="Kata kunci nama acara atau lokasi...">
      </div>
      <div class="col-md-3">
        <select name="category" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= esc($cat['slug']) ?>" <?= $currentCategory === $cat['slug'] ? 'selected' : '' ?>>
              <?= esc($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <input type="date" name="date" value="<?= esc($dateFilter) ?>" class="form-control">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-tiketin flex-grow-1">Filter</button>
        <a href="<?= base_url('events') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</section>

<section class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <span class="small text-muted">Menampilkan <strong><?= count($events) ?></strong> acara tersedia</span>
  </div>

  <?php if ($events === []): ?>
    <div class="card card-clean p-5 text-center">
      <i class="bi bi-calendar-x fs-1 text-muted mb-2"></i>
      <h5 class="fw-bold">Acara Tidak Ditemukan</h5>
      <p class="text-muted small mb-3">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
      <div><a href="<?= base_url('events') ?>" class="btn btn-outline-primary btn-sm">Tampilkan Semua Acara</a></div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($events as $ev): ?>
        <div class="col-md-6 col-lg-4">
          <div class="event-card h-100 d-flex flex-column">
            <img src="<?= esc(poster_url($ev['poster'])) ?>" class="event-card-img" alt="<?= esc($ev['event_name']) ?>">
            <div class="p-3 d-flex flex-column flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary"><?= esc($ev['category_name']) ?></span>
                <span class="badge <?= $ev['total_available'] > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                  <?= $ev['total_available'] > 0 ? 'Sisa ' . $ev['total_available'] : 'Habis' ?>
                </span>
              </div>
              <h2 class="h6 fw-bold mb-2"><?= esc($ev['event_name']) ?></h2>
              <p class="small text-muted mb-2"><i class="bi bi-calendar3 me-1"></i><?= esc(tgl_indo($ev['event_date'])) ?> &bull; <?= esc(substr($ev['start_time'], 0, 5)) ?> - <?= esc(substr($ev['end_time'], 0, 5)) ?> WIB</p>
              <p class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($ev['venue']) ?></p>
              <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                <div>
                  <div class="text-muted" style="font-size:11px;">Mulai dari</div>
                  <div class="fw-bold text-primary"><?= esc(rupiah($ev['min_price'])) ?></div>
                </div>
                <a href="<?= base_url('events/' . $ev['slug']) ?>" class="btn btn-sm btn-tiketin">Detail &amp; Pesan</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?= $this->endSection() ?>
