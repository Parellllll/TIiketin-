<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-4">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
      <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Beranda</a></li>
      <li class="breadcrumb-item"><a href="<?= base_url('events') ?>">Acara</a></li>
      <li class="breadcrumb-item active"><?= esc($event['event_name']) ?></li>
    </ol>
  </nav>

  <form action="<?= base_url('customer/bookings') ?>" method="post" id="bookingForm">
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">

    <div class="row g-4">
      <!-- Left: Poster, Deskripsi & Pilihan Kategori Tiket -->
      <div class="col-lg-8">
        <div class="card card-clean overflow-hidden mb-4">
          <img src="<?= esc(poster_url($event['poster'])) ?>" alt="<?= esc($event['event_name']) ?>" class="w-100" style="max-height:360px; object-fit:cover;">
          <div class="p-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
              <span class="badge bg-primary-subtle text-primary"><?= esc($event['category_name']) ?></span>
              <span class="badge bg-light text-dark border"><i class="bi bi-building me-1"></i>Penyelenggara: <?= esc($event['organizer_name']) ?></span>
            </div>
            <h1 class="h3 fw-bold mb-3" style="color:#123B72;"><?= esc($event['event_name']) ?></h1>

            <div class="row g-3 p-3 rounded-3 mb-3" style="background:#F8FAFC; border:1px solid #E2E8F0;">
              <div class="col-md-6">
                <div class="small text-muted">Tanggal &amp; Waktu</div>
                <div class="fw-semibold"><i class="bi bi-calendar-event text-primary me-1"></i><?= esc(tgl_indo($event['event_date'])) ?></div>
                <div class="small text-muted"><?= esc(substr($event['start_time'], 0, 5)) ?> &ndash; <?= esc(substr($event['end_time'], 0, 5)) ?> WIB</div>
              </div>
              <div class="col-md-6">
                <div class="small text-muted">Lokasi / Venue</div>
                <div class="fw-semibold"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= esc($event['venue']) ?></div>
                <div class="small text-muted"><?= esc($event['address']) ?></div>
              </div>
            </div>

            <h5 class="fw-bold mb-2">Deskripsi Acara</h5>
            <p class="text-secondary mb-0" style="white-space:pre-line;"><?= esc($event['description']) ?></p>
          </div>
        </div>

        <!-- Kategori Tiket (FR-027 & FR-028) -->
        <div class="card card-clean p-4 mb-4">
          <h4 class="h5 fw-bold mb-1" style="color:#123B72;">Pilih Kategori Tiket</h4>
          <p class="text-muted small mb-3">Stok dihitung otomatis secara real-time: <code>Available = Quota - Reserved - Sold</code>.</p>

          <?php if ($ticketCategories === []): ?>
            <div class="alert alert-warning mb-0">Belum ada kategori tiket yang dibuka untuk acara ini.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($ticketCategories as $tc): ?>
                <?php
                  $avail  = \App\Models\TicketCategoryModel::availableQty($tc);
                  $onSale = \App\Models\TicketCategoryModel::isOnSale($tc);
                  $maxBuy = min($avail, (int) $tc['max_per_order']);
                ?>
                <div class="p-3 rounded-3 border <?= $onSale ? 'bg-white' : 'bg-light opacity-75' ?>">
                  <div class="row align-items-center g-3">
                    <div class="col-md-7">
                      <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold fs-6"><?= esc($tc['ticket_name']) ?></span>
                        <?php if (!$onSale): ?>
                          <span class="badge bg-danger-subtle text-danger"><?= $avail <= 0 ? 'Kuota Habis' : 'Tidak Aktif / Tutup' ?></span>
                        <?php else: ?>
                          <span class="badge bg-success-subtle text-success">Tersisa <?= $avail ?> tiket</span>
                        <?php endif; ?>
                      </div>
                      <div class="small text-muted mt-1"><?= esc($tc['description'] ?: 'Tiket akses resmi acara.') ?></div>
                      <div class="small text-muted mt-1">Maks. <?= (int) $tc['max_per_order'] ?> tiket/transaksi</div>
                    </div>
                    <div class="col-md-3 text-md-end">
                      <div class="fw-bold fs-5" style="color:#123B72;"><?= esc(rupiah($tc['price'])) ?></div>
                      <div class="small text-muted">per tiket</div>
                    </div>
                    <div class="col-md-2">
                      <?php if ($onSale): ?>
                        <input
                          type="number"
                          name="qty[<?= (int) $tc['id'] ?>]"
                          class="form-control text-center fw-bold ticket-qty-input"
                          min="0"
                          max="<?= $maxBuy ?>"
                          value="0"
                          data-price="<?= (float) $tc['price'] ?>"
                          data-name="<?= esc($tc['ticket_name']) ?>"
                        >
                      <?php else: ?>
                        <input type="number" class="form-control text-center" value="0" disabled>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Data Pemesan / Peserta (FR-030) -->
        <div class="card card-clean p-4">
          <h4 class="h5 fw-bold mb-3" style="color:#123B72;">Data Pemesan / Peserta</h4>
          <div class="row g-3">
            <div class="col-md-12">
              <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="customer_name" class="form-control" required value="<?= esc(old('customer_name', session()->get('user_name') ?? '')) ?>" placeholder="Nama lengkap sesuai identitas">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Email Pengiriman E-Ticket <span class="text-danger">*</span></label>
              <input type="email" name="customer_email" class="form-control" required value="<?= esc(old('customer_email', session()->get('user_email') ?? '')) ?>" placeholder="email@contoh.com">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-bold">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
              <input type="text" name="customer_phone" class="form-control" required value="<?= esc(old('customer_phone', '081234567890')) ?>" placeholder="08xxxxxxxxxx">
            </div>
          </div>
        </div>
      </div>

      <!-- Right Sticky Checkout Summary (PRD 11.1) -->
      <div class="col-lg-4">
        <div class="card card-clean p-4 sticky-top" style="top:84px;">
          <h5 class="fw-bold mb-3" style="color:#123B72;">Ringkasan Pesanan</h5>
          <div id="selectedItemsList" class="small text-muted mb-3">
            Belum ada tiket yang dipilih.
          </div>

          <hr>
          <div class="d-flex justify-content-between small mb-2">
            <span class="text-muted">Subtotal</span>
            <strong id="calcSubtotal">Rp 0</strong>
          </div>
          <div class="d-flex justify-content-between small mb-2">
            <span class="text-muted">Biaya Admin</span>
            <strong id="calcAdminFee"><?= esc(rupiah($adminFee)) ?></strong>
          </div>
          <div class="d-flex justify-content-between small mb-2">
            <span class="text-muted">Diskon</span>
            <strong>Rp 0</strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold">Total Pembayaran</span>
            <span class="fs-4 fw-bold text-primary" id="calcTotal">Rp 0</span>
          </div>

          <?php if (session()->get('user_id')): ?>
            <button type="submit" id="checkoutBtn" class="btn btn-tiketin-accent btn-lg w-100" disabled>
              Buat Booking &amp; Bayar &rarr;
            </button>
          <?php else: ?>
            <a href="<?= base_url('login') ?>" class="btn btn-tiketin btn-lg w-100">
              <i class="bi bi-box-arrow-in-right me-1"></i>Login untuk Memesan
            </a>
          <?php endif; ?>

          <div class="small text-muted text-center mt-3">
            <i class="bi bi-clock-history me-1"></i>Stok direservasi selama <strong>15 menit</strong> setelah booking dibuat.
          </div>
        </div>
      </div>
    </div>
  </form>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const adminFee = <?= json_encode((float) $adminFee) ?>;
  const inputs = document.querySelectorAll('.ticket-qty-input');
  const listEl = document.getElementById('selectedItemsList');
  const subEl = document.getElementById('calcSubtotal');
  const feeEl = document.getElementById('calcAdminFee');
  const totalEl = document.getElementById('calcTotal');
  const btn = document.getElementById('checkoutBtn');

  function fmt(num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
  }

  function recalc() {
    let subtotal = 0;
    let totalQty = 0;
    let html = '';

    inputs.forEach((inp) => {
      const qty = Math.max(0, parseInt(inp.value || '0', 10));
      const price = parseFloat(inp.dataset.price || '0');
      const name = inp.dataset.name || '';
      if (qty > 0) {
        totalQty += qty;
        subtotal += qty * price;
        html += `<div class="d-flex justify-content-between mb-1"><span>${name} &times; ${qty}</span><span class="fw-semibold text-dark">${fmt(qty * price)}</span></div>`;
      }
    });

    listEl.innerHTML = html || 'Belum ada tiket yang dipilih.';
    subEl.textContent = fmt(subtotal);
    feeEl.textContent = totalQty > 0 ? fmt(adminFee) : 'Rp 0';
    totalEl.textContent = totalQty > 0 ? fmt(subtotal + adminFee) : 'Rp 0';
    if (btn) btn.disabled = totalQty === 0;
  }

  inputs.forEach((inp) => inp.addEventListener('input', recalc));
  recalc();
})();
</script>
<?= $this->endSection() ?>
