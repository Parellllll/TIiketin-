<?php

namespace App\Controllers;

use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventModel;
use App\Services\TicketService;

class ValidationController extends BaseController
{
    public function index()
    {
        $role    = $this->currentRole();
        $userId  = $this->currentUserId();
        $eventId = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $events  = (new EventModel())->getForManagement($role, $userId);
        $logs    = (new CheckInModel())->getRecentLogs($role, $userId, $eventId, 40);
        $tickets = (new ETicketModel())->getForManagement($role, $userId, $eventId);

        $validTickets = array_values(array_filter($tickets, static fn ($t) => $t['status'] === 'Valid' && $t['booking_status'] === 'Paid'));

        return view('admin/checkin/index', [
            'title'          => 'Validasi QR & Check-In — TIKETIN',
            'events'         => $events,
            'selectedEvent'  => $eventId,
            'logs'           => $logs,
            'validTickets'   => array_slice($validTickets, 0, 8),
            'totalTickets'   => count($tickets),
            'checkedInCount' => count(array_filter($tickets, static fn ($t) => $t['status'] === 'Used')),
        ]);
    }

    public function scan()
    {
        $token   = (string) $this->request->getPost('qr_token');
        $eventId = $this->request->getPost('event_id') ? (int) $this->request->getPost('event_id') : null;

        $result = (new TicketService())->validateAndCheckIn(
            $token,
            $this->currentUserId(),
            $this->currentRole(),
            $eventId
        );

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($result);
        }

        return redirect()->back()->with('scan_result', $result);
    }
}
