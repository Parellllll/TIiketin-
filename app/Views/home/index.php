<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<!-- Hero Section (PRD 9.2) -->
<section class="tiketin-hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <span class="badge rounded-pill mb-3 px-3 py-2" style="background:rgba(245,158,11,0.2); color:#FDE68A; border:1px solid rgba(245,158,11,0.4);">
          <i class="bi bi-lightning-charge-fill me-1"></i> E-Ticket PDF &amp; Validasi QR Code Real-Time
        </span>
        <h1 class="display-5 fw-bold mb-3">Temukan &amp; Pesan Tiket Acara Favorit Anda Lebih Mudah.</h1>
        <p class="lead text-white-50 mb-0" style="max-width:640px;">
          Platform pemesanan tiket online untuk seminar, workshop, konser, kegiatan pendidikan, festival, hingga acara komunitas. Aman, transparan, dan bebas antre.
        </p>
      </div>
      <div class="col-lg-4">
        <div class="row g-3 text-center">
          <div class="col-6">
            <div class="p-3 rounded-4" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.16);">
              <div class="fs-3 fw-bold text-white"><?= esc($totalEvents) ?>+</div>
              <div class="small text-white-50">Acara Aktif</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 rounded-4" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.16);">
              <div class="fs-3 fw-bold" style="color:#F59E0B;">100%</div>
              <div class="small text-white-50">Akurasi Stok</div>
            </div>
          </div>
          <div class="col-12">
            <div class="p-3 rounded-4 d-flex align-items-center justify-content-center gap-2" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.16);">
              <i class="bi bi-qr-code fs-4" style="color:#F59E0B;"></i>
              <span class="small text-white">QR Code Token Acak Anti-Duplikasi</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Search Bar -->
<div class="container">
  <div class="card hero-search-card p-3 p-md-4 bg-white">
    <form action="<?= base_url('events') ?>" method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-bold mb-1">Cari Acara atau Lokasi</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Seminar CI4, Konser, Surabaya...">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-bold mb-1">Kategori</label>
        <select name="category" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= esc($cat['slug']) ?>"><?= esc($cat['category_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-bold mb-1">Tanggal</label>
        <input type="date" name="date" class="form-control">
      </div>
      <div class="col-md-2 d-grid">
        <button type="submit" class="btn btn-tiketin-accent py-2">
          <i class="bi bi-search me-1"></i>Cari
        </button>
      </div>
    </form>
  </div>
</div>

<!-- 5 Kategori Tiket (PRD 1.3) -->
<section class="container my-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h2 class="h4 fw-bold mb-1" style="color:#123B72;">Jelajah Berdasarkan Kategori</h2>
      <p class="text-muted small mb-0">5 jenis acara yang dikelola pada TIKETIN</p>
    </div>
    <a href="<?= base_url('events') ?>" class="small fw-semibold text-decoration-none">Lihat semua &rarr;</a>
  </div>
  <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
    <?php foreach ($categories as $cat): ?>
      <div class="col">
        <a href="<?= base_url('events?category=' . urlencode($cat['slug'])) ?>" class="category-pill-card h-100">
          <div class="category-icon-box"><i class="bi <?= esc($cat['icon']) ?>"></i></div>
          <div class="fw-bold small"><?= esc($cat['category_name']) ?></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Event Populer -->
<section class="container my-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h2 class="h4 fw-bold mb-1" style="color:#123B72;">Acara Populer &amp; Unggulan</h2>
      <p class="text-muted small mb-0">Acara paling diminati minggu ini</p>
    </div>
  </div>
  <div class="row g-4">
    <?php foreach ($featuredEvents as $ev): ?>
      <div class="col-md-4">
        <div class="event-card h-100 d-flex flex-column">
          <img src="<?= esc(poster_url($ev['poster'])) ?>" class="event-card-img" alt="<?= esc($ev['event_name']) ?>">
          <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-primary-subtle text-primary"><?= esc($ev['category_name']) ?></span>
              <span class="small text-muted"><i class="bi bi-calendar3 me-1"></i><?= esc(tgl_indo($ev['event_date'])) ?></span>
            </div>
            <h3 class="h6 fw-bold mb-2"><?= esc($ev['event_name']) ?></h3>
            <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1 text-danger"></i><?= esc($ev['venue']) ?></div>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted" style="font-size:11px;">Mulai dari</div>
                <div class="fw-bold text-primary"><?= esc(rupiah($ev['min_price'])) ?></div>
              </div>
              <a href="<?= base_url('events/' . $ev['slug']) ?>" class="btn btn-sm btn-tiketin">Pesan Tiket</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Event Terbaru -->
<section class="container my-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h2 class="h4 fw-bold mb-1" style="color:#123B72;">Acara Terbaru</h2>
      <p class="text-muted small mb-0">Seluruh jadwal acara yang siap dipesan</p>
    </div>
    <a href="<?= base_url('events') ?>" class="btn btn-sm btn-outline-primary">Semua Acara</a>
  </div>
  <div class="row g-4">
    <?php foreach ($latestEvents as $ev): ?>
      <div class="col-md-6 col-lg-4">
        <div class="event-card h-100 d-flex flex-column">
          <img src="<?= esc(poster_url($ev['poster'])) ?>" class="event-card-img" alt="<?= esc($ev['event_name']) ?>">
          <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-light text-dark border"><?= esc($ev['category_name']) ?></span>
              <span class="badge <?= $ev['total_available'] > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                <?= $ev['total_available'] > 0 ? 'Sisa ' . $ev['total_available'] . ' tiket' : 'Habis' ?>
              </span>
            </div>
            <h3 class="h6 fw-bold mb-2"><?= esc($ev['event_name']) ?></h3>
            <div class="small text-muted mb-1"><i class="bi bi-calendar-event me-1"></i><?= esc(tgl_indo($ev['event_date'])) ?> &bull; <?= esc(substr($ev['start_time'], 0, 5)) ?> WIB</div>
            <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($ev['venue']) ?></div>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <div class="fw-bold" style="color:#123B72;"><?= esc(rupiah($ev['min_price'])) ?></div>
              <a href="<?= base_url('events/' . $ev['slug']) ?>" class="btn btn-sm btn-outline-primary fw-semibold">Lihat Detail &rarr;</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?= $this->endSection() ?>
