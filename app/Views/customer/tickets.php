<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1" style="color:#123B72;">Tiket Saya (E-Ticket &amp; QR Code)</h1>
      <p class="text-muted small mb-0">Tunjukkan QR Code di bawah kepada Ticket Officer saat check-in di lokasi acara.</p>
    </div>
    <a href="<?= base_url('events') ?>" class="btn btn-tiketin btn-sm">+ Cari Acara Lain</a>
  </div>

  <?php if ($tickets === []): ?>
    <div class="card card-clean p-5 text-center">
      <i class="bi bi-ticket-perforated fs-1 text-muted mb-2"></i>
      <h5 class="fw-bold">Belum Ada E-Ticket</h5>
      <p class="small text-muted mb-3">E-Ticket akan otomatis diterbitkan setelah pembayaran booking Anda berstatus <strong>Paid</strong>.</p>
      <div><a href="<?= base_url('events') ?>" class="btn btn-tiketin btn-sm">Jelajah Acara</a></div>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($tickets as $t): ?>
        <div class="col-lg-6">
          <div class="eticket-box shadow-sm h-100 d-flex flex-column">
            <div class="eticket-banner d-flex justify-content-between align-items-center">
              <div>
                <div class="small text-white-50">TIKETIN OFFICIAL E-TICKET</div>
                <div class="fw-bold fs-6"><?= esc($t['event_name']) ?></div>
              </div>
              <span class="badge bg-warning text-dark fw-bold"><?= esc($t['ticket_name']) ?></span>
            </div>

            <div class="p-3 p-md-4 flex-grow-1">
              <div class="row g-3 align-items-center">
                <div class="col-sm-7">
                  <div class="mb-2">
                    <div class="text-muted" style="font-size:11px;">NOMOR TIKET</div>
                    <div class="mono fw-bold"><?= esc($t['ticket_code']) ?></div>
                  </div>
                  <div class="mb-2">
                    <div class="text-muted" style="font-size:11px;">NAMA PESERTA</div>
                    <div class="fw-semibold"><?= esc($t['attendee_name']) ?></div>
                  </div>
                  <div class="mb-2">
                    <div class="text-muted" style="font-size:11px;">JADWAL &amp; LOKASI</div>
                    <div class="small fw-semibold"><?= esc(tgl_indo($t['event_date'])) ?> &bull; <?= esc(substr($t['start_time'], 0, 5)) ?> WIB</div>
                    <div class="small text-muted"><?= esc($t['venue']) ?></div>
                  </div>
                  <div>
                    <span class="small text-muted me-1">Status:</span> <?= status_badge($t['status']) ?>
                  </div>
                </div>
                <div class="col-sm-5 text-center border-start">
                  <img src="<?= $t['qr_image'] ?>" alt="QR Code <?= esc($t['ticket_code']) ?>" class="img-fluid border rounded-3 p-2 bg-white mx-auto" style="max-width:155px;">
                  <div class="mono text-muted mt-1 text-truncate" style="font-size:10px;" title="<?= esc($t['qr_token']) ?>">Token: <?= esc(substr($t['qr_token'], 0, 12)) ?>...</div>
                </div>
              </div>
            </div>

            <div class="px-4 py-3 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
              <span class="small text-muted mono">Booking: <?= esc($t['booking_code']) ?></span>
              <a href="<?= base_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank" class="btn btn-sm btn-tiketin">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Unduh E-Ticket PDF
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?= $this->endSection() ?>
