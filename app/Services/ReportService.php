<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    /**
     * Ringkasan statistik Dashboard Admin / Organizer / Officer (FR-068 & PRD 9.4).
     */
    public function getDashboardStats(string $roleSlug, int $userId): array
    {
        $db = \Config\Database::connect();

        $eventModel = new EventModel();
        $events     = $eventModel->getForManagement($roleSlug, $userId);
        $eventIds   = array_column($events, 'id');

        $totalEvents     = count($events);
        $totalQuota      = array_sum(array_column($events, 'total_quota'));
        $totalSold       = array_sum(array_column($events, 'total_sold'));
        $totalAvailable  = array_sum(array_column($events, 'total_available'));

        $bookingModel    = new BookingModel();
        $bookings        = $bookingModel->getForManagement($roleSlug, $userId);
        $paidBookings    = array_filter($bookings, static fn ($b) => $b['status'] === 'Paid');
        $pendingBookings = array_filter($bookings, static fn ($b) => $b['status'] === 'Pending');
        $totalRevenue    = array_sum(array_map(static fn ($b) => (float) $b['total_amount'], $paidBookings));

        $tickets         = (new ETicketModel())->getForManagement($roleSlug, $userId);
        $totalTickets    = count($tickets);
        $checkedInCount  = count(array_filter($tickets, static fn ($t) => $t['status'] === 'Used'));

        // Data grafik pendapatan per acara
        $chartLabels  = [];
        $chartRevenue = [];
        $chartSold    = [];
        foreach ($events as $ev) {
            $evPaid = array_filter($paidBookings, static fn ($b) => (int) $b['event_id'] === (int) $ev['id']);
            $rev    = array_sum(array_map(static fn ($b) => (float) $b['total_amount'], $evPaid));
            $chartLabels[]  = mb_strimwidth($ev['event_name'], 0, 26, '...');
            $chartRevenue[] = $rev;
            $chartSold[]    = (int) $ev['total_sold'];
        }

        // Acara terpopuler berdasarkan sold_qty
        $popularEvents = $events;
        usort($popularEvents, static fn ($a, $b) => ($b['total_sold'] <=> $a['total_sold']));

        return [
            'total_events'      => $totalEvents,
            'total_quota'       => $totalQuota,
            'total_sold'        => $totalSold,
            'total_available'   => $totalAvailable,
            'total_bookings'    => count($bookings),
            'paid_bookings'     => count($paidBookings),
            'pending_bookings'  => count($pendingBookings),
            'total_revenue'     => $totalRevenue,
            'total_tickets'     => $totalTickets,
            'checked_in_count'  => $checkedInCount,
            'checkin_rate'      => $totalTickets > 0 ? round(($checkedInCount / $totalTickets) * 100, 1) : 0,
            'recent_bookings'   => array_slice($bookings, 0, 6),
            'popular_events'    => array_slice($popularEvents, 0, 5),
            'recent_checkins'   => (new CheckInModel())->getRecentLogs($roleSlug, $userId, null, 6),
            'chart_labels'      => $chartLabels,
            'chart_revenue'     => $chartRevenue,
            'chart_sold'        => $chartSold,
            'total_users'       => $roleSlug === 'admin' ? $db->table('users')->where('deleted_at', null)->countAllResults() : 0,
        ];
    }

    /**
     * Mengambil data tabel untuk 7 jenis laporan pada PRD 4.8 (FR-061 s.d. FR-067).
     */
    public function getReportDataset(string $type, string $roleSlug, int $userId, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $db = \Config\Database::connect();

        switch ($type) {
            case 'events': // FR-061 Daftar acara
                $events = (new EventModel())->getForManagement($roleSlug, $userId);
                $rows   = array_map(static fn ($e) => [
                    $e['event_name'], $e['category_name'], $e['event_date'], $e['venue'],
                    $e['total_quota'], $e['total_sold'], $e['total_available'], $e['status'],
                ], $events);
                return [
                    'title'   => 'Laporan Daftar Acara (FR-061)',
                    'headers' => ['Nama Acara', 'Kategori', 'Tanggal', 'Lokasi', 'Kuota', 'Terjual', 'Tersedia', 'Status'],
                    'rows'    => $rows,
                ];

            case 'payments': // FR-063 Transaksi pembayaran
                $pays = (new PaymentModel())->getForManagement($roleSlug, $userId);
                $pays = $this->filterByDate($pays, 'created_at', $dateFrom, $dateTo);
                $rows = array_map(static fn ($p) => [
                    $p['payment_reference'], $p['booking_code'], $p['event_name'], $p['customer_name'],
                    $p['payment_method'], (float) $p['amount'], $p['payment_status'], $p['paid_at'] ?? '-',
                ], $pays);
                return [
                    'title'   => 'Laporan Transaksi Pembayaran (FR-063)',
                    'headers' => ['Referensi', 'Kode Booking', 'Acara', 'Customer', 'Metode', 'Nominal (Rp)', 'Status', 'Waktu Bayar'],
                    'rows'    => $rows,
                ];

            case 'revenue_per_event': // FR-064 Pendapatan per acara
                $events   = (new EventModel())->getForManagement($roleSlug, $userId);
                $bookings = (new BookingModel())->getForManagement($roleSlug, $userId, 'Paid', $eventId);
                $bookings = $this->filterByDate($bookings, 'booking_date', $dateFrom, $dateTo);
                $rows     = [];
                foreach ($events as $ev) {
                    if ($eventId && (int) $ev['id'] !== $eventId) {
                        continue;
                    }
                    $evBookings = array_filter($bookings, static fn ($b) => (int) $b['event_id'] === (int) $ev['id']);
                    $trxCount   = count($evBookings);
                    $subtotal   = array_sum(array_map(static fn ($b) => (float) $b['subtotal'], $evBookings));
                    $adminFee   = array_sum(array_map(static fn ($b) => (float) $b['admin_fee'], $evBookings));
                    $total      = array_sum(array_map(static fn ($b) => (float) $b['total_amount'], $evBookings));
                    $rows[]     = [$ev['event_name'], $ev['event_date'], $trxCount, $ev['total_sold'], $subtotal, $adminFee, $total];
                }
                return [
                    'title'   => 'Laporan Pendapatan per Acara (FR-064)',
                    'headers' => ['Nama Acara', 'Tanggal', 'Transaksi Paid', 'Tiket Terjual', 'Subtotal (Rp)', 'Biaya Admin (Rp)', 'Total Pendapatan (Rp)'],
                    'rows'    => $rows,
                ];

            case 'sales_per_category': // FR-065 Penjualan per kategori tiket
                $builder = $db->table('ticket_categories tc')
                    ->select('e.event_name, tc.ticket_name, tc.price, tc.quota, tc.reserved_qty, tc.sold_qty')
                    ->join('events e', 'e.id = tc.event_id')
                    ->where('tc.deleted_at', null);
                if ($roleSlug === 'organizer') {
                    $builder->where('e.organizer_id', $userId);
                }
                if ($eventId) {
                    $builder->where('e.id', $eventId);
                }
                $list = $builder->get()->getResultArray();
                $rows = array_map(static fn ($r) => [
                    $r['event_name'], $r['ticket_name'], (float) $r['price'],
                    (int) $r['quota'], (int) $r['reserved_qty'], (int) $r['sold_qty'],
                    (float) $r['price'] * (int) $r['sold_qty'],
                ], $list);
                return [
                    'title'   => 'Laporan Penjualan per Kategori Tiket (FR-065)',
                    'headers' => ['Acara', 'Kategori Tiket', 'Harga (Rp)', 'Kuota', 'Reservasi', 'Terjual', 'Estimasi Omzet (Rp)'],
                    'rows'    => $rows,
                ];

            case 'attendees': // FR-066 Daftar peserta
                $tickets = (new ETicketModel())->getForManagement($roleSlug, $userId, $eventId);
                $rows    = array_map(static fn ($t) => [
                    $t['ticket_code'], $t['booking_code'], $t['event_name'], $t['ticket_name'],
                    $t['attendee_name'], $t['attendee_email'], $t['status'], $t['issued_at'],
                ], $tickets);
                return [
                    'title'   => 'Laporan Daftar Peserta (FR-066)',
                    'headers' => ['Kode Tiket', 'Kode Booking', 'Acara', 'Kategori', 'Nama Peserta', 'Email', 'Status Tiket', 'Terbit'],
                    'rows'    => $rows,
                ];

            case 'attendance': // FR-067 Kehadiran peserta
                $logs = (new CheckInModel())->getRecentLogs($roleSlug, $userId, $eventId, 500);
                $logs = $this->filterByDate($logs, 'checkin_time', $dateFrom, $dateTo);
                $rows = array_map(static fn ($c) => [
                    $c['checkin_time'], $c['ticket_code'], $c['event_name'], $c['ticket_name'],
                    $c['attendee_name'], $c['officer_name'], $c['status'],
                ], $logs);
                return [
                    'title'   => 'Laporan Kehadiran Peserta / Check-In (FR-067)',
                    'headers' => ['Waktu Check-In', 'Kode Tiket', 'Acara', 'Kategori', 'Peserta', 'Petugas', 'Status'],
                    'rows'    => $rows,
                ];

            case 'sales': // FR-062 Penjualan tiket (default)
            default:
                $bookings = (new BookingModel())->getForManagement($roleSlug, $userId, null, $eventId);
                $bookings = $this->filterByDate($bookings, 'booking_date', $dateFrom, $dateTo);
                $rows     = array_map(static fn ($b) => [
                    $b['booking_code'], $b['booking_date'], $b['event_name'], $b['customer_name'],
                    (float) $b['subtotal'], (float) $b['admin_fee'], (float) $b['total_amount'], $b['status'],
                ], $bookings);
                return [
                    'title'   => 'Laporan Penjualan Tiket (FR-062)',
                    'headers' => ['Kode Booking', 'Tanggal Booking', 'Acara', 'Pemesan', 'Subtotal (Rp)', 'Admin Fee (Rp)', 'Total (Rp)', 'Status'],
                    'rows'    => $rows,
                ];
        }
    }

    public function generatePdfBytes(string $html, string $paper = 'A4', string $orientation = 'portrait'): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return $dompdf->output();
    }

    public function generateExcelBytes(array $dataset): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan TIKETIN');

        $sheet->setCellValue('A1', 'TIKETIN - ' . $dataset['title']);
        $sheet->setCellValue('A2', 'Dicetak pada: ' . date('Y-m-d H:i:s'));

        $colIndex = 1;
        foreach ($dataset['headers'] as $header) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex) . '4';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $colIndex++;
        }

        $rowNum = 5;
        foreach ($dataset['rows'] as $row) {
            $colIndex = 1;
            foreach ($row as $val) {
                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex) . $rowNum;
                $sheet->setCellValue($cell, $val);
                $colIndex++;
            }
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return (string) ob_get_clean();
    }

    private function filterByDate(array $rows, string $field, ?string $from, ?string $to): array
    {
        if (!$from && !$to) {
            return $rows;
        }
        return array_values(array_filter($rows, static function ($row) use ($field, $from, $to) {
            $val = substr((string) ($row[$field] ?? ''), 0, 10);
            if ($from && $val < $from) {
                return false;
            }
            if ($to && $val > $to) {
                return false;
            }
            return true;
        }));
    }
}
