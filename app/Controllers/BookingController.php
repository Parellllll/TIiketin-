<?php

namespace App\Controllers;

use App\Models\AppSettingModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\BookingService;

class BookingController extends BaseController
{
    public function index()
    {
        (new BookingService())->releaseExpiredBookings();

        return view('customer/dashboard', [
            'title'        => 'Riwayat Pemesanan — TIKETIN',
            'bookings'     => (new BookingModel())->getByUser($this->currentUserId()),
            'tickets'      => (new ETicketModel())->getFullByUser($this->currentUserId()),
            'paidCount'    => (new BookingModel())->where(['user_id' => $this->currentUserId(), 'status' => 'Paid'])->countAllResults(),
            'pendingCount' => (new BookingModel())->where(['user_id' => $this->currentUserId(), 'status' => 'Pending'])->countAllResults(),
        ]);
    }

    public function store()
    {
        $rules = [
            'event_id'       => 'required|integer',
            'customer_name'  => 'required|min_length[3]|max_length[120]',
            'customer_email' => 'required|valid_email',
            'customer_phone' => 'required|min_length[8]|max_length[30]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $eventId    = (int) $this->request->getPost('event_id');
        $quantities = $this->request->getPost('qty');
        if (!is_array($quantities)) {
            return redirect()->back()->with('error', 'Silakan pilih minimal 1 tiket.');
        }

        try {
            $booking = (new BookingService())->createBooking(
                $this->currentUserId(),
                $eventId,
                $quantities,
                [
                    'name'  => $this->request->getPost('customer_name'),
                    'email' => $this->request->getPost('customer_email'),
                    'phone' => $this->request->getPost('customer_phone'),
                ]
            );

            return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                ->with('success', 'Booking berhasil dibuat! Selesaikan pembayaran sebelum batas waktu berakhir.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(string $code)
    {
        (new BookingService())->releaseExpiredBookings();

        $booking = (new BookingModel())->getWithEventByCode($code);
        if (!$booking) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }
        if ($this->currentRole() === 'customer' && (int) $booking['user_id'] !== $this->currentUserId()) {
            return redirect()->to('/customer/dashboard')->with('error', 'Anda tidak memiliki akses ke booking ini.');
        }

        $items    = (new BookingItemModel())->getByBooking((int) $booking['id']);
        $payments = (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll();
        $tickets  = (new ETicketModel())->select('e_tickets.*, ticket_categories.ticket_name')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_items.booking_id', $booking['id'])
            ->findAll();

        $settings = (new AppSettingModel())->getAllMap();

        return view('customer/booking_detail', [
            'title'           => 'Detail Booking ' . $booking['booking_code'] . ' — TIKETIN',
            'booking'         => $booking,
            'items'           => $items,
            'payments'        => $payments,
            'tickets'         => $tickets,
            'bankAccountInfo' => $settings['bank_account_info'] ?? 'Bank BCA 0884129901 a.n. PT TIKETIN Indonesia',
        ]);
    }

    public function cancel(string $code)
    {
        $booking = (new BookingModel())->where('booking_code', $code)->first();
        if (!$booking) {
            return redirect()->back()->with('error', 'Booking tidak ditemukan.');
        }

        try {
            (new BookingService())->cancelBooking((int) $booking['id'], $this->currentUserId(), $this->currentRole());
            return redirect()->back()->with('success', "Booking {$code} berhasil dibatalkan dan stok tiket dikembalikan.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function adminIndex()
    {
        (new BookingService())->releaseExpiredBookings();

        $status   = trim((string) $this->request->getGet('status'));
        $eventId  = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;
        $bookings = (new BookingModel())->getForManagement(
            $this->currentRole(),
            $this->currentUserId(),
            $status !== '' ? $status : null,
            $eventId
        );

        return view('admin/bookings/index', [
            'title'         => 'Kelola Pemesanan — TIKETIN',
            'bookings'      => $bookings,
            'events'        => (new EventModel())->getForManagement($this->currentRole(), $this->currentUserId()),
            'filterStatus'  => $status,
            'filterEventId' => $eventId,
        ]);
    }

    public function adminShow(string $code)
    {
        $booking = (new BookingModel())->getWithEventByCode($code);
        if (!$booking) {
            return redirect()->to('/admin/bookings')->with('error', 'Booking tidak ditemukan.');
        }
        if ($this->currentRole() === 'organizer' && (int) $booking['organizer_id'] !== $this->currentUserId()) {
            return redirect()->to('/admin/bookings')->with('error', 'Akses ditolak untuk booking ini.');
        }

        $items    = (new BookingItemModel())->getByBooking((int) $booking['id']);
        $payments = (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll();
        $tickets  = (new ETicketModel())->select('e_tickets.*, ticket_categories.ticket_name')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_items.booking_id', $booking['id'])
            ->findAll();

        return view('admin/bookings/show', [
            'title'    => 'Detail Booking ' . $booking['booking_code'] . ' — Admin TIKETIN',
            'booking'  => $booking,
            'items'    => $items,
            'payments' => $payments,
            'tickets'  => $tickets,
        ]);
    }

    public function releaseExpired()
    {
        $count = (new BookingService())->releaseExpiredBookings();
        return redirect()->back()->with('success', "Pembersihan selesai: {$count} booking kedaluwarsa dilepas stoknya.");
    }
}
