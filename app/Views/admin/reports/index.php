<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php
  $queryStr = http_build_query(array_filter([
    'type'     => $reportType,
    'from'     => $dateFrom,
    'to'       => $dateTo,
    'event_id' => $filterEventId,
  ]));
?>
<div class="card card-clean mb-4 p-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <h5 class="fw-bold mb-0" style="color:#123B72;">Laporan &amp; Ekspor Data (FR-061 s.d. FR-067)</h5>
      <small class="text-muted">Ekspor langsung ke PDF (Dompdf) dan Excel <code>.xlsx</code> (PhpSpreadsheet)</small>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= base_url('admin/reports/export/pdf?' . $queryStr) ?>" class="btn btn-danger btn-sm">
        <i class="bi bi-file-earmark-pdf-fill me-1"></i>Unduh PDF
      </a>
      <a href="<?= base_url('admin/reports/export/excel?' . $queryStr) ?>" class="btn btn-success btn-sm">
        <i class="bi bi-file-earmark-excel-fill me-1"></i>Unduh Excel (.xlsx)
      </a>
    </div>
  </div>

  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-bold">Jenis Laporan</label>
      <select name="type" class="form-select form-select-sm">
        <?php
          $types = [
            'sales'              => 'FR-062: Penjualan Tiket',
            'events'             => 'FR-061: Daftar Acara',
            'payments'           => 'FR-063: Transaksi Pembayaran',
            'revenue_per_event'  => 'FR-064: Pendapatan per Acara',
            'sales_per_category' => 'FR-065: Penjualan per Kategori Tiket',
            'attendees'          => 'FR-066: Daftar Peserta',
            'attendance'         => 'FR-067: Kehadiran Peserta (Check-In)',
          ];
          foreach ($types as $k => $label):
        ?>
          <option value="<?= $k ?>" <?= $reportType === $k ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-bold">Filter Acara</label>
      <select name="event_id" class="form-select form-select-sm">
        <option value="">Semua Acara</option>
        <?php foreach ($events as $ev): ?>
          <option value="<?= (int) $ev['id'] ?>" <?= (int) $filterEventId === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-bold">Dari Tanggal</label>
      <input type="date" name="from" value="<?= esc($dateFrom ?? '') ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-bold">Sampai Tanggal</label>
      <input type="date" name="to" value="<?= esc($dateTo ?? '') ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" class="btn btn-tiketin btn-sm">Tampilkan</button>
    </div>
  </form>
</div>

<div class="card card-clean">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold" style="color:#123B72;"><?= esc($dataset['title']) ?></h6>
    <span class="badge bg-primary-subtle text-primary"><?= count($dataset['rows']) ?> baris</span>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle datatable-init small">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <?php foreach ($dataset['headers'] as $h): ?>
              <th><?= esc($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dataset['rows'] as $idx => $row): ?>
            <tr>
              <td><?= $idx + 1 ?></td>
              <?php foreach ($row as $cell): ?>
                <td><?= esc(is_float($cell) ? rupiah($cell) : (string) $cell) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
