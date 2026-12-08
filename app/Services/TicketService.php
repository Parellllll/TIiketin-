<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventOfficerModel;

class TicketService
{
    /**
     * Menerbitkan e-ticket unik & qr_token acak untuk seluruh booking_items
     * setelah pembayaran terverifikasi Paid (idempotent: tidak menerbitkan ganda).
     */
    public function issueTicketsForBooking(int $bookingId): array
    {
        $bookingModel = new BookingModel();
        $itemModel    = new BookingItemModel();
        $ticketModel  = new ETicketModel();

        $booking = $bookingModel->find($bookingId);
        if (!$booking) {
            throw new \RuntimeException('Booking tidak ditemukan.');
        }

        $items   = $itemModel->where('booking_id', $bookingId)->findAll();
        $created = [];
        $now     = date('Y-m-d H:i:s');

        foreach ($items as $item) {
            $existingCount = $ticketModel->where('booking_item_id', $item['id'])->countAllResults();
            if ($existingCount >= (int) $item['quantity']) {
                continue;
            }

            $need = (int) $item['quantity'] - $existingCount;
            for ($i = 1; $i <= $need; $i++) {
                $seq        = $existingCount + $i;
                $ticketCode = 'ETK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $qrToken    = bin2hex(random_bytes(16)); // 32 hex chars unpredictable token (PRD 11.4)

                $attendeeName = $booking['customer_name'] . ($seq > 1 ? " (Tamu {$seq})" : '');
                $id = $ticketModel->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $ticketCode,
                    'attendee_name'   => $attendeeName,
                    'attendee_email'  => $booking['customer_email'],
                    'qr_token'        => $qrToken,
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ], true);

                $created[] = $ticketModel->find($id);
            }
        }

        return $created;
    }

    /**
     * Validasi QR Code & Check-in atomik (PRD 4.7 & 11.4).
     * Mencegah race condition dua petugas memindai tiket bersamaan.
     */
    public function validateAndCheckIn(string $rawInput, int $officerId, string $officerRole, ?int $selectedEventId = null): array
    {
        $token = trim($rawInput);
        if ($token === '') {
            return ['ok' => false, 'code' => 'EMPTY', 'message' => 'Kode QR atau Nomor Tiket tidak boleh kosong.'];
        }

        $db          = \Config\Database::connect();
        $ticketModel = new ETicketModel();
        $checkinModel = new CheckInModel();
        $officerModel = new EventOfficerModel();

        $db->transBegin();
        try {
            $ticket = $ticketModel->findByQrOrCode($token);
            if (!$ticket) {
                $db->transRollback();
                return ['ok' => false, 'code' => 'NOT_FOUND', 'message' => 'Tiket tidak ditemukan atau kode QR tidak valid.'];
            }

            // Otorisasi akses acara bagi Organizer / Officer (PRD Bab 3)
            if ($officerRole === 'organizer' && (int) $ticket['organizer_id'] !== $officerId) {
                $db->transRollback();
                return ['ok' => false, 'code' => 'FORBIDDEN', 'message' => 'Tiket ini milik acara organizer lain.'];
            }
            if ($officerRole === 'officer' && !$officerModel->isAssigned((int) $ticket['event_id'], $officerId)) {
                $db->transRollback();
                return ['ok' => false, 'code' => 'FORBIDDEN', 'message' => 'Anda tidak ditugaskan sebagai petugas pada acara ini.'];
            }
            if ($selectedEventId && (int) $ticket['event_id'] !== $selectedEventId) {
                $db->transRollback();
                return [
                    'ok'      => false,
                    'code'    => 'WRONG_EVENT',
                    'message' => 'Tiket terdaftar untuk acara berbeda: ' . $ticket['event_name'],
                    'ticket'  => $ticket,
                ];
            }

            // Cek status pembayaran booking
            if ($ticket['booking_status'] !== 'Paid') {
                $db->transRollback();
                return [
                    'ok'      => false,
                    'code'    => 'UNPAID',
                    'message' => 'Booking belum berstatus Paid (Status saat ini: ' . $ticket['booking_status'] . ').',
                    'ticket'  => $ticket,
                ];
            }

            // Cek status tiket (Cancelled / Used)
            if ($ticket['status'] === 'Cancelled') {
                $db->transRollback();
                return [
                    'ok'      => false,
                    'code'    => 'CANCELLED',
                    'message' => 'Tiket telah dibatalkan dan tidak berlaku.',
                    'ticket'  => $ticket,
                ];
            }

            if ($ticket['status'] === 'Used') {
                $prev = $checkinModel->where('e_ticket_id', $ticket['id'])->orderBy('id', 'DESC')->first();
                $db->transRollback();
                return [
                    'ok'      => false,
                    'code'    => 'ALREADY_USED',
                    'message' => 'DITOLAK! Tiket sudah pernah digunakan untuk check-in pada ' . ($prev['checkin_time'] ?? '-') . '.',
                    'ticket'  => $ticket,
                ];
            }

            // Atomic conditional update: hanya sukses jika status masih 'Valid'
            $db->table('e_tickets')
                ->where('id', $ticket['id'])
                ->where('status', 'Valid')
                ->update(['status' => 'Used']);

            if ($db->affectedRows() !== 1) {
                $db->transRollback();
                return [
                    'ok'      => false,
                    'code'    => 'RACE_CONDITION',
                    'message' => 'Tiket baru saja dipindai oleh petugas lain.',
                    'ticket'  => $ticket,
                ];
            }

            $now = date('Y-m-d H:i:s');
            $checkinModel->insert([
                'e_ticket_id'  => $ticket['id'],
                'officer_id'   => $officerId,
                'checkin_time' => $now,
                'status'       => 'Success',
                'notes'        => 'Check-in valid via QR Scanner',
            ]);

            $db->transCommit();

            (new ActivityLogService())->log($officerId, 'TICKET_CHECKIN', "Check-in sukses untuk tiket {$ticket['ticket_code']} ({$ticket['attendee_name']}).");

            $ticket['status']       = 'Used';
            $ticket['checkin_time'] = $now;

            return [
                'ok'      => true,
                'code'    => 'SUCCESS',
                'message' => 'CHECK-IN BERHASIL! Tiket valid atas nama ' . $ticket['attendee_name'] . '.',
                'ticket'  => $ticket,
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['ok' => false, 'code' => 'ERROR', 'message' => 'Terjadi kesalahan validasi: ' . $e->getMessage()];
        }
    }
}
