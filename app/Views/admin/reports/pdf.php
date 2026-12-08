<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= esc($dataset['title']) ?></title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #0F172A; }
    .header { border-bottom: 2px solid #123B72; padding-bottom: 10px; margin-bottom: 14px; }
    h1 { color: #123B72; font-size: 16px; margin: 0 0 4px 0; }
    .meta { color: #64748B; font-size: 10px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #123B72; color: #FFFFFF; text-align: left; padding: 7px 8px; font-size: 10px; }
    td { border-bottom: 1px solid #CBD5E1; padding: 6px 8px; }
    tr:nth-child(even) td { background: #F8FAFC; }
  </style>
</head>
<body>
  <div class="header">
    <h1>TIKETIN &mdash; <?= esc($dataset['title']) ?></h1>
    <div class="meta">
      Periode: <?= esc($dateFrom ?: 'Semua') ?> s.d. <?= esc($dateTo ?: 'Sekarang') ?>
      &nbsp;|&nbsp; Dicetak: <?= esc(date('d/m/Y H:i:s')) ?> WIB
      &nbsp;|&nbsp; Total Baris: <?= count($dataset['rows']) ?>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <?php foreach ($dataset['headers'] as $h): ?>
          <th><?= esc($h) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php if ($dataset['rows'] === []): ?>
        <tr><td colspan="<?= count($dataset['headers']) + 1 ?>" style="text-align:center;">Tidak ada data.</td></tr>
      <?php else: ?>
        <?php foreach ($dataset['rows'] as $i => $row): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <?php foreach ($row as $cell): ?>
              <td><?= esc(is_float($cell) ? rupiah($cell) : (string) $cell) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>
