<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>E-Ticket <?= esc($ticket['ticket_code']) ?></title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; color: #0F172A; font-size: 12px; margin: 0; padding: 20px; }
    .ticket-card { border: 2px solid #123B72; border-radius: 10px; overflow: hidden; }
    .header { background: #123B72; color: #FFFFFF; padding: 18px 22px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .brand { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
    .subtitle { font-size: 10px; color: #BFDBFE; text-transform: uppercase; }
    .badge { display: inline-block; background: #F59E0B; color: #0F172A; padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 11px; }
    .body { padding: 20px 22px; }
    .layout { width: 100%; border-collapse: collapse; }
    .left { width: 67%; vertical-align: top; padding-right: 18px; border-right: 1px dashed #CBD5E1; }
    .right { width: 33%; vertical-align: middle; text-align: center; padding-left: 16px; }
    .event-title { font-size: 17px; font-weight: bold; color: #123B72; margin-bottom: 12px; }
    .meta-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .meta-table td { padding: 6px 4px; vertical-align: top; }
    .label { font-size: 9.5px; color: #64748B; text-transform: uppercase; font-weight: bold; }
    .value { font-size: 12px; font-weight: bold; color: #0F172A; margin-top: 2px; }
    .qr-img { width: 145px; height: 145px; border: 1px solid #E2E8F0; padding: 6px; }
    .status-box { margin-top: 8px; padding: 4px 10px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-weight: bold; font-size: 11px; display: inline-block; }
    .footer { background: #F1F5F9; padding: 10px 22px; font-size: 10px; color: #475569; border-top: 1px solid #E2E8F0; }
  </style>
</head>
<body>
  <div class="ticket-card">
    <div class="header">
      <table class="header-table">
        <tr>
          <td>
            <div class="subtitle">Official Electronic Ticket</div>
            <div class="brand">TIKETIN</div>
          </td>
          <td style="text-align:right;">
            <span class="badge"><?= esc($ticket['ticket_name']) ?></span>
            <div style="font-size:11px; margin-top:4px;">No. Tiket: <strong><?= esc($ticket['ticket_code']) ?></strong></div>
          </td>
        </tr>
      </table>
    </div>

    <div class="body">
      <table class="layout">
        <tr>
          <td class="left">
            <div class="event-title"><?= esc($ticket['event_name']) ?></div>
            <table class="meta-table">
              <tr>
                <td width="50%">
                  <div class="label">Nama Peserta</div>
                  <div class="value"><?= esc($ticket['attendee_name']) ?></div>
                </td>
                <td width="50%">
                  <div class="label">Email Peserta</div>
                  <div class="value"><?= esc($ticket['attendee_email']) ?></div>
                </td>
              </tr>
              <tr>
                <td>
                  <div class="label">Nomor Booking</div>
                  <div class="value"><?= esc($ticket['booking_code']) ?></div>
                </td>
                <td>
                  <div class="label">Kategori Tiket</div>
                  <div class="value"><?= esc($ticket['ticket_name']) ?> (<?= esc(rupiah($ticket['unit_price'])) ?>)</div>
                </td>
              </tr>
              <tr>
                <td>
                  <div class="label">Tanggal &amp; Waktu</div>
                  <div class="value"><?= esc(tgl_indo($ticket['event_date'])) ?><br><?= esc(substr($ticket['start_time'], 0, 5)) ?> - <?= esc(substr($ticket['end_time'], 0, 5)) ?> WIB</div>
                </td>
                <td>
                  <div class="label">Lokasi / Venue</div>
                  <div class="value"><?= esc($ticket['venue']) ?></div>
                  <div style="font-size:10px; color:#64748B;"><?= esc($ticket['address']) ?></div>
                </td>
              </tr>
              <tr>
                <td colspan="2">
                  <div class="label">Diterbitkan Pada</div>
                  <div style="font-size:11px; color:#334155;"><?= esc(tgl_indo($ticket['issued_at'], true)) ?></div>
                </td>
              </tr>
            </table>
          </td>

          <td class="right">
            <div class="label" style="margin-bottom:6px;">Scan QR Saat Check-In</div>
            <img src="<?= $qrUri ?>" class="qr-img" alt="QR Code">
            <div style="font-size:9px; color:#64748B; margin-top:4px; word-break:break-all;"><?= esc($ticket['ticket_code']) ?></div>
            <div class="status-box">STATUS: <?= esc(strtoupper($ticket['status'])) ?></div>
          </td>
        </tr>
      </table>
    </div>

    <div class="footer">
      Tiket ini berlaku untuk 1 (satu) peserta dan 1 (satu) kali check-in. Token QR diverifikasi secara real-time oleh sistem TIKETIN.
    </div>
  </div>
</body>
</html>
