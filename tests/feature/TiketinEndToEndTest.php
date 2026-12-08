<?php

namespace Tests\Feature;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\QRCodeService;
use App\Services\ReportService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian Unit, Integrasi, HTTP Controller, dan Keamanan TIKETIN (PRD Bab 12).
 */
final class TiketinEndToEndTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = 'App\Database\Seeds\TiketinSeeder';

    public function testPublicPagesReturnHttp200(): void
    {
        $res = $this->get('/');
        $res->assertOK();
        $res->assertSee('TIKETIN');

        $res = $this->get('/events');
        $res->assertOK();
        $res->assertSee('Indonesia Web Architecture');

        $res = $this->get('/events/indonesia-web-architecture-ci-summit-2026');
        $res->assertOK();
        $res->assertSee('Early Bird');

        $this->get('/login')->assertOK();
        $this->get('/register')->assertOK();
        $this->get('/forgot-password')->assertOK();
    }

    public function testAuthRbacAndAllRoleDashboardsRenderCleanly(): void
    {
        // Guest harus diarahkan ke /login
        $this->get('/admin/dashboard')->assertRedirectTo('/login');
        $this->get('/customer/dashboard')->assertRedirectTo('/login');

        // Customer session
        $custSession = [
            'user_id'    => 4,
            'user_name'  => 'Raka Pratama',
            'user_email' => 'customer@tiketin.id',
            'role_slug'  => 'customer',
            'role_name'  => 'Customer',
        ];
        // Customer tidak boleh akses /admin/users
        $this->withSession($custSession)->get('/admin/users')->assertRedirectTo('/');

        // Customer pages
        $res = $this->withSession($custSession)->get('/customer/dashboard');
        $res->assertOK();
        $res->assertSee('TKT-20261202-0001');

        $res = $this->withSession($custSession)->get('/customer/tickets');
        $res->assertOK();
        $res->assertSee('ETK-20261202-A101');

        $this->withSession($custSession)->get('/customer/bookings/TKT-20261202-0001')->assertOK();
        $this->withSession($custSession)->get('/customer/profile')->assertOK();

        // Download E-Ticket PDF
        $pdfRes = $this->withSession($custSession)->get('/customer/tickets/ETK-20261202-A101/pdf');
        $pdfRes->assertOK();
        $this->assertStringStartsWith('%PDF-', $pdfRes->response()->getBody());

        // Super Admin session: seluruh halaman Admin render HTTP 200
        $adminSession = [
            'user_id'    => 1,
            'user_name'  => 'Admin TIKETIN',
            'user_email' => 'admin@tiketin.id',
            'role_slug'  => 'admin',
            'role_name'  => 'Super Admin',
        ];
        foreach ([
            '/admin/dashboard',
            '/admin/events',
            '/admin/events/create',
            '/admin/categories',
            '/admin/tickets',
            '/admin/bookings',
            '/admin/bookings/TKT-20261202-0001',
            '/admin/payments',
            '/admin/etickets',
            '/admin/checkin',
            '/admin/users',
            '/admin/reports',
            '/admin/settings',
        ] as $url) {
            $r = $this->withSession($adminSession)->get($url);
            $r->assertOK();
        }

        // Organizer session
        $orgSession = [
            'user_id'    => 2,
            'user_name'  => 'Nusantara Events',
            'user_email' => 'organizer@tiketin.id',
            'role_slug'  => 'organizer',
            'role_name'  => 'Event Organizer',
        ];
        $this->withSession($orgSession)->get('/organizer/dashboard')->assertOK();
        $this->withSession($orgSession)->get('/admin/users')->assertRedirectTo('/');

        // Ticket Officer session
        $offSession = [
            'user_id'    => 3,
            'user_name'  => 'Hendra Check-In',
            'user_email' => 'officer@tiketin.id',
            'role_slug'  => 'officer',
            'role_name'  => 'Ticket Officer',
        ];
        $offRes = $this->withSession($offSession)->get('/officer/checkin');
        $offRes->assertOK();
        $offRes->assertSee('Pemindai');
    }

    public function testBookingStockReservationPaymentWebhookEticketAndCheckIn(): void
    {
        $tcModel        = new TicketCategoryModel();
        $bookingService = new BookingService();
        $paymentService = new PaymentService();
        $ticketService  = new TicketService();

        $beforeTc    = $tcModel->find(1);
        $beforeAvail = TicketCategoryModel::availableQty($beforeTc);

        // 1. Buat Booking 2 tiket
        $booking = $bookingService->createBooking(4, 1, [1 => 2], [
            'name'  => 'Raka Pratama',
            'email' => 'customer@tiketin.id',
            'phone' => '081234567890',
        ]);

        $this->assertSame('Pending', $booking['status']);
        $this->assertEquals(250000.0, (float) $booking['subtotal']);
        $this->assertEquals(5000.0, (float) $booking['admin_fee']);
        $this->assertEquals(255000.0, (float) $booking['total_amount']);

        $afterReserve = $tcModel->find(1);
        $this->assertSame($beforeAvail - 2, TicketCategoryModel::availableQty($afterReserve));
        $this->assertSame((int) $beforeTc['reserved_qty'] + 2, (int) $afterReserve['reserved_qty']);

        // 2. Buat Transaksi Pembayaran
        $payment = $paymentService->createPayment((int) $booking['id'], 4, 'QRIS');
        $this->assertSame('Pending', $payment['payment_status']);

        // 3. Callback dengan signature palsu ditolak (HTTP 401)
        $rawPayload = (string) json_encode([
            'gateway_event_id'  => 'GW-TEST-001',
            'payment_reference' => $payment['payment_reference'],
            'status'            => 'Paid',
            'amount'            => 255000,
        ]);
        $badSig = $paymentService->handleWebhook($rawPayload, 'invalid_sig');
        $this->assertFalse($badSig['ok']);
        $this->assertSame(401, $badSig['http']);

        // 4. Callback dengan signature HMAC valid via POST /webhooks/payment
        $rawPayload2 = (string) json_encode([
            'gateway_event_id'  => 'GW-TEST-002',
            'payment_reference' => $payment['payment_reference'],
            'status'            => 'Paid',
            'amount'            => 255000,
        ]);
        $validSig = $paymentService->signPayload($rawPayload2);
        $httpHook = $this->withHeaders([
            'Content-Type'        => 'application/json',
            'X-Tiketin-Signature' => $validSig,
        ])->withBody($rawPayload2)->post('/webhooks/payment');
        $httpHook->assertOK();

        $paidBooking = (new BookingModel())->find($booking['id']);
        $this->assertSame('Paid', $paidBooking['status']);

        $afterPaidTc = $tcModel->find(1);
        $this->assertSame((int) $beforeTc['reserved_qty'], (int) $afterPaidTc['reserved_qty']);
        $this->assertSame((int) $beforeTc['sold_qty'] + 2, (int) $afterPaidTc['sold_qty']);

        // 5. Idempotency: callback berulang tidak menerbitkan tiket ganda
        $dupRes = $paymentService->handleWebhook($rawPayload2, $validSig);
        $this->assertTrue($dupRes['ok']);

        $issuedTickets = (new ETicketModel())
            ->select('e_tickets.*')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $booking['id'])
            ->findAll();
        $this->assertCount(2, $issuedTickets);
        $this->assertSame(32, strlen($issuedTickets[0]['qr_token']));

        // 6. Generate QR Code PNG
        $qrUri = (new QRCodeService())->generatePngDataUri($issuedTickets[0]['qr_token']);
        $this->assertStringStartsWith('data:image/png;base64,', $qrUri);

        // 7. Check-In Pertama oleh Officer (ID 3) harus SUKSES
        $scan1 = $ticketService->validateAndCheckIn($issuedTickets[0]['qr_token'], 3, 'officer', 1);
        $this->assertTrue($scan1['ok']);
        $this->assertSame('SUCCESS', $scan1['code']);

        // 8. Check-In Kedua pada tiket yang sama harus DITOLAK (ALREADY_USED)
        $scan2 = $ticketService->validateAndCheckIn($issuedTickets[0]['qr_token'], 3, 'officer', 1);
        $this->assertFalse($scan2['ok']);
        $this->assertSame('ALREADY_USED', $scan2['code']);
    }

    public function testExpiredBookingReleasesReservedStock(): void
    {
        $tcModel        = new TicketCategoryModel();
        $bookingService = new BookingService();

        $before  = $tcModel->find(2);
        $booking = $bookingService->createBooking(4, 1, [2 => 2], [
            'name'  => 'Raka Pratama',
            'email' => 'customer@tiketin.id',
            'phone' => '081234567890',
        ]);

        (new BookingModel())->update($booking['id'], [
            'expired_at' => date('Y-m-d H:i:s', strtotime('-2 minutes')),
        ]);

        $released = $bookingService->releaseExpiredBookings();
        $this->assertGreaterThanOrEqual(1, $released);

        $updatedBooking = (new BookingModel())->find($booking['id']);
        $this->assertSame('Expired', $updatedBooking['status']);

        $after = $tcModel->find(2);
        $this->assertSame((int) $before['reserved_qty'], (int) $after['reserved_qty']);
    }

    public function testReportExportsPdfAndExcel(): void
    {
        $reportService = new ReportService();
        $dataset       = $reportService->getReportDataset('sales', 'admin', 1);

        $html     = view('admin/reports/pdf', ['dataset' => $dataset, 'dateFrom' => null, 'dateTo' => null]);
        $pdfBytes = $reportService->generatePdfBytes($html, 'A4', 'landscape');
        $this->assertStringStartsWith('%PDF-', $pdfBytes);

        $xlsxBytes = $reportService->generateExcelBytes($dataset);
        $this->assertStringStartsWith('PK', $xlsxBytes);
    }
}
