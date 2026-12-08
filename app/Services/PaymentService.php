<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;

class PaymentService
{
    public function getWebhookSecret(): string
    {
        return (string) env('tiketin.webhookSecret', 'tiketin_pbkk_webhook_secret_2026');
    }

    public function signPayload(string $rawJson): string
    {
        return hash_hmac('sha256', $rawJson, $this->getWebhookSecret());
    }

    /**
     * Membuat transaksi pembayaran untuk sebuah booking Pending (PRD 4.5 FR-037).
     */
    public function createPayment(int $bookingId, int $userId, string $method, array $manualData = []): array
    {
        (new BookingService())->releaseExpiredBookings();

        $booking = (new BookingModel())->find($bookingId);
        if (!$booking) {
            throw new \RuntimeException('Booking tidak ditemukan.');
        }
        if ((int) $booking['user_id'] !== $userId) {
            throw new \RuntimeException('Booking bukan milik akun Anda.');
        }
        if ($booking['status'] === 'Paid') {
            throw new \RuntimeException('Booking ini sudah lunas dibayar.');
        }
        if ($booking['status'] !== 'Pending') {
            throw new \RuntimeException('Booking tidak dapat dibayar karena status: ' . $booking['status']);
        }

        $paymentModel = new PaymentModel();
        $ref          = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        $paymentId = $paymentModel->insert([
            'booking_id'        => $bookingId,
            'payment_reference' => $ref,
            'payment_method'    => $method,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'Pending',
            'sender_name'       => $manualData['sender_name'] ?? null,
            'sender_bank'       => $manualData['sender_bank'] ?? null,
            'sender_account'    => $manualData['sender_account'] ?? null,
            'proof_file'        => $manualData['proof_file'] ?? null,
        ], true);

        (new ActivityLogService())->log($userId, 'PAYMENT_CREATED', "Membuat pembayaran {$ref} ({$method}) untuk {$booking['booking_code']}.");

        return $paymentModel->find($paymentId);
    }

    /**
     * Menangani Webhook Callback Payment Gateway (PRD 4.5 FR-039..043 & 11.5):
     * - Verifikasi HMAC-SHA256 signature
     * - Idempotency via payment_logs.gateway_event_id
     * - Validasi referensi & nominal
     * - Transisi atomik reserved_qty -> sold_qty + penerbitan E-Ticket otomatis
     */
    public function handleWebhook(string $rawJson, string $signatureHeader): array
    {
        $payload = json_decode($rawJson, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'http' => 400, 'message' => 'Payload JSON tidak valid.'];
        }

        $expectedSig = $this->signPayload($rawJson);
        $sigValid    = $signatureHeader !== '' && hash_equals($expectedSig, $signatureHeader);

        $eventId    = (string) ($payload['gateway_event_id'] ?? ('EVT-' . bin2hex(random_bytes(6))));
        $paymentRef = (string) ($payload['payment_reference'] ?? '');
        $status     = (string) ($payload['status'] ?? '');
        $amount     = (float) ($payload['amount'] ?? 0);

        $logModel     = new PaymentLogModel();
        $paymentModel = new PaymentModel();

        // Idempotency check (PRD 11.5)
        $existingLog = $logModel->where('gateway_event_id', $eventId)->first();
        if ($existingLog) {
            return ['ok' => true, 'http' => 200, 'message' => 'Event sudah pernah diproses (idempotent).'];
        }

        $payment = $paymentModel->where('payment_reference', $paymentRef)->first();

        $logModel->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $eventId,
            'payload'          => $rawJson,
            'signature_valid'  => $sigValid ? 1 : 0,
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);

        if (!$sigValid) {
            return ['ok' => false, 'http' => 401, 'message' => 'Signature webhook tidak valid.'];
        }
        if (!$payment) {
            return ['ok' => false, 'http' => 404, 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }
        if (abs((float) $payment['amount'] - $amount) > 0.01) {
            return ['ok' => false, 'http' => 422, 'message' => 'Nominal callback tidak sesuai tagihan.'];
        }

        if ($status === 'Paid') {
            $this->markPaymentAsPaid((int) $payment['id'], null);
            return ['ok' => true, 'http' => 200, 'message' => 'Pembayaran terverifikasi Paid dan E-Ticket telah diterbitkan.'];
        }

        if (in_array($status, ['Failed', 'Expired'], true)) {
            $paymentModel->update($payment['id'], ['payment_status' => $status]);
            return ['ok' => true, 'http' => 200, 'message' => "Status pembayaran diperbarui menjadi {$status}."];
        }

        return ['ok' => false, 'http' => 422, 'message' => 'Status callback tidak dikenali.'];
    }

    /**
     * Verifikasi manual oleh Admin/Organizer (untuk Transfer Bank + bukti transfer).
     */
    public function verifyManualPayment(int $paymentId, int $verifierId, bool $approve): void
    {
        $payment = (new PaymentModel())->find($paymentId);
        if (!$payment) {
            throw new \RuntimeException('Data pembayaran tidak ditemukan.');
        }

        if ($approve) {
            $this->markPaymentAsPaid($paymentId, $verifierId);
        } else {
            (new PaymentModel())->update($paymentId, [
                'payment_status' => 'Failed',
                'verified_by'    => $verifierId,
            ]);
            (new ActivityLogService())->log($verifierId, 'PAYMENT_REJECTED', "Menolak pembayaran {$payment['payment_reference']}.");
        }
    }

    /**
     * Transisi atomik pembayaran sukses:
     * - Satu booking hanya boleh diselesaikan oleh 1 pembayaran sukses (PRD 8.3)
     * - Pindah stok reserved_qty -> sold_qty (PRD 8.4)
     * - Terbitkan E-Ticket & QR Token unik (PRD 4.6)
     */
    public function markPaymentAsPaid(int $paymentId, ?int $verifierId): void
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            $payment = $db->table('payments')->where('id', $paymentId)->get()->getRowArray();
            if (!$payment) {
                throw new \RuntimeException('Pembayaran tidak ditemukan.');
            }
            $booking = $db->table('bookings')->where('id', $payment['booking_id'])->get()->getRowArray();
            if (!$booking) {
                throw new \RuntimeException('Booking tidak ditemukan.');
            }

            // Sudah lunas sebelumnya (idempotent guard)
            if ($booking['status'] === 'Paid') {
                $db->transCommit();
                (new TicketService())->issueTicketsForBooking((int) $booking['id']);
                return;
            }

            // Hanya booking Pending yang boleh diselesaikan menjadi Paid
            if ($booking['status'] !== 'Pending') {
                throw new \RuntimeException("Booking {$booking['booking_code']} tidak dapat dilunasi karena berstatus {$booking['status']}.");
            }

            $db->table('bookings')
                ->where('id', $booking['id'])
                ->where('status', 'Pending')
                ->update(['status' => 'Paid', 'updated_at' => $now]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException('Booking telah diproses oleh transaksi lain.');
            }

            $db->table('payments')
                ->where('id', $paymentId)
                ->update([
                    'payment_status' => 'Paid',
                    'verified_by'    => $verifierId,
                    'paid_at'        => $now,
                    'updated_at'     => $now,
                ]);

            // Pindahkan stok reserved_qty -> sold_qty secara atomik
            $items = (new BookingItemModel())->where('booking_id', $booking['id'])->findAll();
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $tc  = $db->table('ticket_categories')->where('id', $item['ticket_category_id'])->get()->getRowArray();
                if ($tc) {
                    $db->table('ticket_categories')
                        ->where('id', $tc['id'])
                        ->update([
                            'reserved_qty' => max(0, (int) $tc['reserved_qty'] - $qty),
                            'sold_qty'     => (int) $tc['sold_qty'] + $qty,
                            'updated_at'   => $now,
                        ]);
                }
            }

            // Terbitkan E-Ticket + QR Token di dalam transaksi yang sama
            (new TicketService())->issueTicketsForBooking((int) $booking['id']);

            $db->transCommit();

            (new ActivityLogService())->log(
                $verifierId ?? (int) $booking['user_id'],
                'PAYMENT_VERIFIED',
                "Pembayaran {$payment['payment_reference']} untuk booking {$booking['booking_code']} terverifikasi Paid & E-Ticket diterbitkan."
            );
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
