<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
  $scanAction = session()->get('role_slug') === 'officer' ? base_url('officer/checkin/scan') : base_url('admin/checkin/scan');
  $scanResult = session()->getFlashdata('scan_result');
?>

<!-- Summary Check-In -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="kpi-card">
      <div class="small text-muted">Total E-Ticket Aktif</div>
      <div class="h4 fw-bold mb-0"><?= (int) $totalTickets ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="kpi-card">
      <div class="small text-muted">Sudah Check-In (Used)</div>
      <div class="h4 fw-bold mb-0 text-success"><?= (int) $checkedInCount ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="kpi-card">
      <div class="small text-muted">Belum Check-In</div>
      <div class="h4 fw-bold mb-0 text-primary"><?= max(0, (int) $totalTickets - (int) $checkedInCount) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Left: QR Scanner & Input Validasi -->
  <div class="col-lg-5">
    <div class="card card-clean p-4 mb-4">
      <h5 class="fw-bold mb-1" style="color:#123B72;"><i class="bi bi-qr-code-scan me-2"></i>Pemindai &amp; Validasi QR (FR-053..059)</h5>
      <p class="small text-muted mb-3">Scan kamera QR Code E-Ticket atau masukkan Token QR / Kode Tiket secara manual.</p>

      <?php if (is_array($scanResult)): ?>
        <div class="alert <?= $scanResult['ok'] ? 'alert-success' : 'alert-danger' ?> shadow-sm">
          <div class="fw-bold mb-1">
            <i class="bi <?= $scanResult['ok'] ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' ?> me-1"></i>
            <?= esc($scanResult['message']) ?>
          </div>
          <?php if (!empty($scanResult['ticket'])): ?>
            <?php $tk = $scanResult['ticket']; ?>
            <div class="small mt-2 pt-2 border-top">
              <div><strong>Tiket:</strong> <span class="mono"><?= esc($tk['ticket_code']) ?></span> (<?= esc($tk['ticket_name']) ?>)</div>
              <div><strong>Peserta:</strong> <?= esc($tk['attendee_name']) ?></div>
              <div><strong>Acara:</strong> <?= esc($tk['event_name']) ?></div>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Camera Scanner Box -->
      <div class="mb-3">
        <div id="qr-reader" class="rounded-3 overflow-hidden border bg-light text-center p-2" style="min-height:80px;">
          <small class="text-muted">Klik tombol di bawah untuk mengaktifkan kamera pemindai QR.</small>
        </div>
        <div class="d-flex gap-2 mt-2">
          <button type="button" id="startCameraBtn" class="btn btn-sm btn-outline-primary flex-grow-1"><i class="bi bi-camera me-1"></i>Aktifkan Kamera QR</button>
          <button type="button" id="stopCameraBtn" class="btn btn-sm btn-outline-secondary d-none">Matikan Kamera</button>
        </div>
      </div>

      <form action="<?= $scanAction ?>" method="post" id="scanForm">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label small fw-bold">Filter Acara Check-In (Opsional)</label>
          <select name="event_id" class="form-select form-select-sm">
            <option value="">Semua Acara yang Ditugaskan</option>
            <?php foreach ($events as $ev): ?>
              <option value="<?= (int) $ev['id'] ?>" <?= (int) $selectedEvent === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">QR Token / Kode Tiket <span class="text-danger">*</span></label>
          <input type="text" name="qr_token" id="qrTokenInput" class="form-control mono" required placeholder="Scan QR atau ketik ETK-... / token 32 hex" autofocus>
        </div>
        <button type="submit" class="btn btn-tiketin-accent w-100 py-2">
          <i class="bi bi-shield-check me-1"></i>Validasi &amp; Check-In Sekarang
        </button>
      </form>

      <?php if ($validTickets !== []): ?>
        <div class="mt-4 pt-3 border-top">
          <div class="small fw-bold text-muted mb-2">Contoh Cepat Tiket Valid (Klik untuk uji scan):</div>
          <div class="d-flex flex-wrap gap-1">
            <?php foreach ($validTickets as $vt): ?>
              <button type="button" class="btn btn-sm btn-light border mono quick-qr" style="font-size:11px;" data-token="<?= esc($vt['qr_token']) ?>">
                <?= esc($vt['ticket_code']) ?> (<?= esc($vt['attendee_name']) ?>)
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right: Riwayat Check-In (FR-059 & FR-060) -->
  <div class="col-lg-7">
    <div class="card card-clean">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold" style="color:#123B72;">Riwayat Check-In Terbaru</h5>
        <span class="badge bg-success-subtle text-success"><?= count($logs) ?> log</span>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle datatable-init small">
            <thead class="table-light">
              <tr><th>Waktu</th><th>Kode Tiket</th><th>Peserta &amp; Acara</th><th>Petugas</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $l): ?>
                <tr>
                  <td class="text-muted text-nowrap"><?= esc(tgl_indo($l['checkin_time'], true)) ?></td>
                  <td class="mono fw-bold"><?= esc($l['ticket_code']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= esc($l['attendee_name']) ?></div>
                    <div class="text-muted"><?= esc(mb_strimwidth($l['event_name'], 0, 28, '...')) ?> (<?= esc($l['ticket_name']) ?>)</div>
                  </td>
                  <td><?= esc($l['officer_name']) ?></td>
                  <td><?= status_badge($l['status']) ?></td>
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

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
  document.querySelectorAll('.quick-qr').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('qrTokenInput').value = btn.dataset.token;
      document.getElementById('qrTokenInput').focus();
    });
  });

  let qrScanner = null;
  const startBtn = document.getElementById('startCameraBtn');
  const stopBtn = document.getElementById('stopCameraBtn');

  startBtn.addEventListener('click', () => {
    if (typeof Html5Qrcode === 'undefined') {
      alert('Library kamera QR tidak dapat dimuat (butuh koneksi internet). Gunakan input manual.');
      return;
    }
    qrScanner = new Html5Qrcode('qr-reader');
    qrScanner.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 220, height: 220 } },
      (decodedText) => {
        document.getElementById('qrTokenInput').value = decodedText;
        qrScanner.stop().then(() => {
          document.getElementById('scanForm').submit();
        });
      }
    ).then(() => {
      startBtn.classList.add('d-none');
      stopBtn.classList.remove('d-none');
    }).catch((err) => {
      alert('Kamera tidak tersedia atau izin ditolak: ' + err);
    });
  });

  stopBtn.addEventListener('click', () => {
    if (qrScanner) {
      qrScanner.stop().then(() => {
        startBtn.classList.remove('d-none');
        stopBtn.classList.add('d-none');
      });
    }
  });
})();
</script>
<?= $this->endSection() ?>
