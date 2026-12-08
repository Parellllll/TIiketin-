<?php

namespace App\Controllers;

use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Services\QRCodeService;
use App\Services\ReportService;

class ETicketController extends BaseController
{
    public function index()
    {
        $tickets = (new ETicketModel())->getFullByUser($this->currentUserId());
        $qrSvc   = new QRCodeService();

        foreach ($tickets as &$t) {
            $t['qr_image'] = $qrSvc->generatePngDataUri($t['qr_token'], 5);
        }
        unset($t);

        return view('customer/tickets', [
            'title'   => 'Tiket Saya (E-Ticket & QR Code) — TIKETIN',
            'tickets' => $tickets,
        ]);
    }

    /**
     * Unduh E-Ticket dalam format PDF menggunakan Dompdf + QR Code PNG (FR-049).
     */
    public function pdf(string $ticketCode)
    {
        $ticket = (new ETicketModel())->getFullByCode($ticketCode);
        if (!$ticket) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('E-Ticket tidak ditemukan.');
        }

        $role = $this->currentRole();
        if ($role === 'customer' && (int) $ticket['user_id'] !== $this->currentUserId()) {
            return redirect()->to('/customer/tickets')->with('error', 'Anda tidak berhak mengunduh tiket ini.');
        }
        if ($role === 'organizer' && (int) $ticket['organizer_id'] !== $this->currentUserId()) {
            return redirect()->to('/admin/etickets')->with('error', 'Akses ditolak.');
        }

        $qrUri = (new QRCodeService())->generatePngDataUri($ticket['qr_token'], 6);
        $html  = view('tickets/pdf', [
            'ticket' => $ticket,
            'qrUri'  => $qrUri,
        ]);

        $pdfBytes = (new ReportService())->generatePdfBytes($html, 'A4', 'portrait');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="ETicket-' . $ticket['ticket_code'] . '.pdf"')
            ->setBody($pdfBytes);
    }

    public function adminIndex()
    {
        $eventId = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;
        $tickets = (new ETicketModel())->getForManagement($this->currentRole(), $this->currentUserId(), $eventId);

        return view('admin/etickets/index', [
            'title'         => 'Daftar E-Ticket — TIKETIN',
            'tickets'       => $tickets,
            'events'        => (new EventModel())->getForManagement($this->currentRole(), $this->currentUserId()),
            'filterEventId' => $eventId,
        ]);
    }
}
