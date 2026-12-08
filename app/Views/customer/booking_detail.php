<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <a href="<?= base_url('customer/dashboard') ?>" class="small text-decoration-none">&larr; Kembali ke Riwayat Booking</a>
      <h1 class="h3 fw-bold mt-1 mb-0" style="color:#123B72;">Booking <span class="mono"><?= esc($booking['booking_code']) ?></span></h1>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?= status_badge($booking['status']) ?>
      <?php if ($booking['status'] === 'Pending'): ?>
        <form action="<?= base_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post" onsubmit="return confirm('Batalkan booking ini dan lepas reservasi stok tiket?');">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan Booking</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="row g-4">
    <!-- Left Column: Payment / E-Tickets -->
    <div class="col-lg-7">
      <?php if ($booking['status'] === 'Pending'): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <i class="bi bi-alarm-fill me-1"></i>
            <strong>Selesaikan Pembayaran Sebelum:</strong> <?= esc(tgl_indo($booking['expired_at'], true)) ?>
          </div>
          <span class="badge text-bg-dark mono" id="expiryCountdown" data-exp="<?= esc($booking['expired_at']) ?>">--:--</span>
        </div>

        <!-- Form Pembayaran (PRD 4.5 FR-036..044) -->
        <div class="card card-clean p-4 mb-4">
          <h5 class="fw-bold mb-1" style="color:#123B72;">Pilih Metode Pembayaran</h5>
          <p class="small text-muted mb-3">Pilih Payment Gateway Sandbox (verifikasi callback otomatis via HMAC signature) atau Transfer Bank Manual.</p>

          <form action="<?= base_url('customer/payments') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">

            <div class="mb-3">
              <label class="form-label small fw-bold">Metode Pembayaran <span class="text-danger">*</span></label>
              <select name="payment_method" id="paymentMethodSelect" class="form-select" required>
                <option value="QRIS">QRIS (Payment Gateway Sandbox)</option>
                <option value="Virtual Account BCA">Virtual Account BCA (Gateway Sandbox)</option>
                <option value="Virtual Account Mandiri">Virtual Account Mandiri (Gateway Sandbox)</option>
                <option value="E-Wallet GoPay">E-Wallet GoPay (Gateway Sandbox)</option>
                <option value="E-Wallet OVO">E-Wallet OVO (Gateway Sandbox)</option>
                <option value="Transfer Bank Manual">Transfer Bank Manual (Upload Bukti)</option>
              </select>
            </div>

            <!-- Sandbox Option -->
            <div id="sandboxBox" class="p-3 rounded-3 mb-3" style="background:#EFF6FF; border:1px solid #BFDBFE;">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="instant_sandbox" value="1" id="instantSandbox" checked>
                <label class="form-check-label small fw-semibold" for="instantSandbox">
                  Simulasikan Callback Gateway Sukses Instan (HMAC-SHA256 Verified &rarr; Status otomatis Paid &amp; Terbitkan E-Ticket)
                </label>
              </div>
              <div class="small text-muted mt-1">Jika tidak dicentang, transaksi dibuat berstatus Pending dan Anda dapat memicu webhook simulasi secara terpisah di bawah.</div>
            </div>

            <!-- Manual Transfer Fields -->
            <div id="manualTransferBox" class="p-3 rounded-3 mb-3 d-none" style="background:#FFFBEB; border:1px solid #FDE68A;">
              <div class="small fw-bold mb-2"><i class="bi bi-bank me-1"></i>Rekening Tujuan: <?= esc($bankAccountInfo) ?></div>
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Nama Pengirim</label>
                  <input type="text" name="sender_name" class="form-control form-control-sm" value="<?= esc($booking['customer_name']) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Bank Pengirim</label>
                  <input type="text" name="sender_bank" class="form-control form-control-sm" placeholder="Contoh: BCA / Mandiri">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Nomor Rekening Pengirim</label>
                  <input type="text" name="sender_account" class="form-control form-control-sm mono" placeholder="0887654321">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-bold">Upload Bukti Transfer (JPG/PNG)</label>
                  <input type="file" name="proof_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-tiketin-accent btn-lg w-100">
              <i class="bi bi-shield-check me-1"></i>Proses Pembayaran &mdash; <?= esc(rupiah($booking['total_amount'])) ?>
            </button>
          </form>
        </div>
      <?php elseif ($booking['status'] === 'Paid'): ?>
        <div class="alert alert-success">
          <i class="bi bi-check-circle-fill me-2"></i>
          <strong>Pembayaran Terverifikasi!</strong> E-Ticket dan QR Code Anda telah terbit dan siap diunduh dalam format PDF.
        </div>

        <div class="card card-clean p-4 mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color:#123B72;">E-Ticket Terbit (<?= count($tickets) ?>)</h5>
            <a href="<?= base_url('customer/tickets') ?>" class="btn btn-sm btn-outline-primary">Buka Semua QR Tiket</a>
          </div>
          <div class="list-group">
            <?php foreach ($tickets as $t): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <div class="mono fw-bold"><?= esc($t['ticket_code']) ?> <?= status_badge($t['status']) ?></div>
                  <div class="small text-muted"><?= esc($t['attendee_name']) ?> &bull; Kategori: <strong><?= esc($t['ticket_name']) ?></strong></div>
                </div>
                <a href="<?= base_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank" class="btn btn-sm btn-tiketin">
                  <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Histori Percobaan Pembayaran (PRD 4.5 FR-042) -->
      <div class="card card-clean p-4">
        <h5 class="fw-bold mb-3" style="color:#123B72;">Histori Pembayaran</h5>
        <?php if ($payments === []): ?>
          <p class="small text-muted mb-0">Belum ada transaksi pembayaran untuk booking ini.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light small">
                <tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($payments as $p): ?>
                  <tr>
                    <td class="mono small fw-bold"><?= esc($p['payment_reference']) ?></td>
                    <td class="small"><?= esc($p['payment_method']) ?></td>
                    <td class="small fw-semibold"><?= esc(rupiah($p['amount'])) ?></td>
                    <td><?= status_badge($p['payment_status']) ?></td>
                    <td>
                      <?php if ($p['payment_status'] === 'Pending' && $booking['status'] === 'Pending' && $p['payment_method'] !== 'Transfer Bank Manual'): ?>
                        <form action="<?= base_url('customer/payments/' . $p['payment_reference'] . '/simulate') ?>" method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="sim_status" value="Paid">
                          <button type="submit" class="btn btn-xs btn-success btn-sm py-0 px-2">Simulasi Callback Paid</button>
                        </form>
                      <?php elseif ($p['proof_file']): ?>
                        <a href="<?= base_url($p['proof_file']) ?>" target="_blank" class="small">Lihat Bukti</a>
                      <?php else: ?>
                        <span class="small text-muted"><?= esc($p['paid_at'] ? tgl_indo($p['paid_at'], true) : '-') ?></span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Column: Ringkasan Tagihan -->
    <div class="col-lg-5">
      <div class="card card-clean p-4">
        <h5 class="fw-bold mb-3" style="color:#123B72;">Ringkasan Acara &amp; Tagihan</h5>
        <div class="fw-bold"><?= esc($booking['event_name']) ?></div>
        <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i><?= esc(tgl_indo($booking['event_date'])) ?> &bull; <?= esc(substr($booking['start_time'], 0, 5)) ?> WIB</div>
        <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($booking['venue']) ?></div>

        <div class="p-3 rounded-3 bg-light small mb-3">
          <div><strong>Pemesan:</strong> <?= esc($booking['customer_name']) ?></div>
          <div><strong>Email:</strong> <?= esc($booking['customer_email']) ?></div>
          <div><strong>No. HP:</strong> <?= esc($booking['customer_phone']) ?></div>
        </div>

        <table class="table table-sm small mb-3">
          <thead>
            <tr class="text-muted"><th>Tiket</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= esc($it['ticket_name']) ?> <div class="text-muted"><?= esc(rupiah($it['unit_price'])) ?></div></td>
                <td class="text-center fw-bold"><?= (int) $it['quantity'] ?></td>
                <td class="text-end fw-semibold"><?= esc(rupiah($it['subtotal'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Subtotal</span><span><?= esc(rupiah($booking['subtotal'])) ?></span></div>
        <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Biaya Admin</span><span><?= esc(rupiah($booking['admin_fee'])) ?></span></div>
        <div class="d-flex justify-content-between small mb-2"><span class="text-muted">Diskon</span><span>- <?= esc(rupiah($booking['discount'])) ?></span></div>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-bold">Total Tagihan</span>
          <span class="fs-4 fw-bold text-primary"><?= esc(rupiah($booking['total_amount'])) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  const sel = document.getElementById('paymentMethodSelect');
  const sandboxBox = document.getElementById('sandboxBox');
  const manualBox = document.getElementById('manualTransferBox');

  if (sel) {
    const sync = () => {
      const isManual = sel.value === 'Transfer Bank Manual';
      sandboxBox.classList.toggle('d-none', isManual);
      manualBox.classList.toggle('d-none', !isManual);
    };
    sel.addEventListener('change', sync);
    sync();
  }

  const cd = document.getElementById('expiryCountdown');
  if (cd && cd.dataset.exp) {
    const target = new Date(cd.dataset.exp.replace(' ', 'T')).getTime();
    const tick = () => {
      const diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
      const m = String(Math.floor(diff / 60)).padStart(2, '0');
      const s = String(diff % 60).padStart(2, '0');
      cd.textContent = diff > 0 ? `${m}:${s}` : 'EXPIRED';
    };
    tick();
    setInterval(tick, 1000);
  }
})();
</script>
<?= $this->endSection() ?>
