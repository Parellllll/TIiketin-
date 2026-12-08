<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    public function store()
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        $method    = trim((string) $this->request->getPost('payment_method'));
        $booking   = (new BookingModel())->find($bookingId);

        if (!$booking) {
            return redirect()->to('/customer/dashboard')->with('error', 'Booking tidak ditemukan.');
        }

        $allowedMethods = ['QRIS', 'Virtual Account BCA', 'Virtual Account Mandiri', 'E-Wallet GoPay', 'E-Wallet OVO', 'Transfer Bank Manual'];
        if (!in_array($method, $allowedMethods, true)) {
            return redirect()->back()->with('error', 'Metode pembayaran tidak valid.');
        }

        $manualData = [];
        if ($method === 'Transfer Bank Manual') {
            $rules = [
                'sender_name'    => 'required|min_length[2]|max_length[120]',
                'sender_bank'    => 'required|max_length[80]',
                'sender_account' => 'required|max_length[60]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $proofPath = $this->handleProofUpload();
            if ($proofPath === false) {
                return redirect()->back()->withInput()->with('error', 'Bukti transfer harus berupa gambar JPG/PNG/WebP maksimal 2MB.');
            }
            $manualData = [
                'sender_name'    => trim((string) $this->request->getPost('sender_name')),
                'sender_bank'    => trim((string) $this->request->getPost('sender_bank')),
                'sender_account' => trim((string) $this->request->getPost('sender_account')),
                'proof_file'     => $proofPath,
            ];
        }

        try {
            $paymentService = new PaymentService();
            $payment        = $paymentService->createPayment($bookingId, $this->currentUserId(), $method, $manualData);

            // Jika memilih metode Gateway Sandbox & user menekan "Bayar Instan (Simulasi Gateway)"
            if ($method !== 'Transfer Bank Manual' && $this->request->getPost('instant_sandbox') === '1') {
                $payload = json_encode([
                    'gateway_event_id'  => 'GW-' . strtoupper(bin2hex(random_bytes(6))),
                    'payment_reference' => $payment['payment_reference'],
                    'status'            => 'Paid',
                    'amount'            => (float) $payment['amount'],
                ]);
                $sig = $paymentService->signPayload((string) $payload);
                $res = $paymentService->handleWebhook((string) $payload, $sig);

                if ($res['ok']) {
                    return redirect()->to('/customer/bookings/' . $booking['booking_code'])
                        ->with('success', 'Pembayaran berhasil diverifikasi melalui callback gateway! E-Ticket & QR Code Anda telah terbit.');
                }
            }

            $msg = $method === 'Transfer Bank Manual'
                ? 'Bukti transfer berhasil diunggah! Menunggu verifikasi Admin/Organizer.'
                : 'Transaksi pembayaran dibuat (' . $payment['payment_reference'] . '). Klik "Simulasi Callback Bayar Sukses" untuk menguji webhook gateway.';

            return redirect()->to('/customer/bookings/' . $booking['booking_code'])->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Simulasi Callback Payment Gateway Sandbox (mengirim payload + HMAC signature resmi ke PaymentService::handleWebhook).
     */
    public function simulateGateway(string $paymentReference)
    {
        $payment = (new PaymentModel())->where('payment_reference', $paymentReference)->first();
        if (!$payment) {
            return redirect()->back()->with('error', 'Referensi pembayaran tidak ditemukan.');
        }
        $booking = (new BookingModel())->find($payment['booking_id']);
        if (!$booking || ((int) $booking['user_id'] !== $this->currentUserId() && $this->currentRole() !== 'admin')) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $simStatus = (string) ($this->request->getPost('sim_status') ?: 'Paid');
        $service   = new PaymentService();
        $payload   = json_encode([
            'gateway_event_id'  => 'SIM-' . strtoupper(bin2hex(random_bytes(6))),
            'payment_reference' => $payment['payment_reference'],
            'status'            => $simStatus,
            'amount'            => (float) $payment['amount'],
        ]);
        $sig = $service->signPayload((string) $payload);
        $res = $service->handleWebhook((string) $payload, $sig);

        return redirect()->to('/customer/bookings/' . $booking['booking_code'])
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    /**
     * Endpoint Webhook eksternal: POST /webhooks/payment (PRD 10.1, 10.2 & 11.5).
     */
    public function webhook()
    {
        $rawBody   = (string) $this->request->getBody();
        $signature = (string) $this->request->getHeaderLine('X-Tiketin-Signature');

        $result = (new PaymentService())->handleWebhook($rawBody, $signature);

        return $this->response
            ->setStatusCode($result['http'])
            ->setJSON([
                'status'  => $result['ok'] ? 'ok' : 'error',
                'message' => $result['message'],
            ]);
    }

    public function adminIndex()
    {
        $status   = trim((string) $this->request->getGet('status'));
        $payments = (new PaymentModel())->getForManagement(
            $this->currentRole(),
            $this->currentUserId(),
            $status !== '' ? $status : null
        );

        return view('admin/payments/index', [
            'title'        => 'Data Pembayaran — TIKETIN',
            'payments'     => $payments,
            'filterStatus' => $status,
        ]);
    }

    public function verify(int $id)
    {
        $approve = $this->request->getPost('action') === 'approve';
        try {
            (new PaymentService())->verifyManualPayment($id, $this->currentUserId(), $approve);
            return redirect()->back()->with(
                $approve ? 'success' : 'error',
                $approve ? 'Pembayaran diverifikasi Paid & E-Ticket otomatis diterbitkan.' : 'Pembayaran ditolak (status Failed).'
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function handleProofUpload()
    {
        $file = $this->request->getFile('proof_file');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$file->isValid() || $file->hasMoved()) {
            return false;
        }
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMime, true) || $file->getSizeByUnit('mb') > 2) {
            return false;
        }
        $dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'proofs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $file->getRandomName();
        $file->move($dir, $name);
        return 'uploads/proofs/' . $name;
    }
}
