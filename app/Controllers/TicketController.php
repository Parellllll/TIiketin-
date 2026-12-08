<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\ActivityLogService;

class TicketController extends BaseController
{
    public function index()
    {
        $eventId = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;
        $events  = (new EventModel())->getForManagement($this->currentRole(), $this->currentUserId());
        $allowedEventIds = array_column($events, 'id');

        $db      = \Config\Database::connect();
        $builder = $db->table('ticket_categories tc')
            ->select('tc.*, e.event_name, e.event_date')
            ->join('events e', 'e.id = tc.event_id')
            ->where('tc.deleted_at', null)
            ->orderBy('tc.event_id', 'DESC')
            ->orderBy('tc.price', 'ASC');

        if ($this->currentRole() === 'organizer') {
            if ($allowedEventIds === []) {
                $tickets = [];
            } else {
                $builder->whereIn('tc.event_id', $allowedEventIds);
                if ($eventId) {
                    $builder->where('tc.event_id', $eventId);
                }
                $tickets = $builder->get()->getResultArray();
            }
        } else {
            if ($eventId) {
                $builder->where('tc.event_id', $eventId);
            }
            $tickets = $builder->get()->getResultArray();
        }

        return view('admin/tickets/index', [
            'title'         => 'Kategori Tiket & Kuota — TIKETIN',
            'tickets'       => $tickets,
            'events'        => $events,
            'filterEventId' => $eventId,
        ]);
    }

    public function store()
    {
        $rules = [
            'event_id'      => 'required|integer',
            'ticket_name'   => 'required|min_length[2]|max_length[100]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|integer|greater_than[0]',
            'max_per_order' => 'required|integer|greater_than[0]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $eventId = (int) $this->request->getPost('event_id');
        $event   = (new EventModel())->find($eventId);
        if (!$event || ($this->currentRole() === 'organizer' && (int) $event['organizer_id'] !== $this->currentUserId())) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin pada acara tersebut.');
        }

        $saleStart = $this->normalizeDatetime($this->request->getPost('sale_start'));
        $saleEnd   = $this->normalizeDatetime($this->request->getPost('sale_end'));

        (new TicketCategoryModel())->insert([
            'event_id'      => $eventId,
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => (int) $this->request->getPost('quota'),
            'reserved_qty'  => 0,
            'sold_qty'      => 0,
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $saleStart,
            'sale_end'      => $saleEnd,
            'status'        => 'active',
        ]);

        (new ActivityLogService())->log($this->currentUserId(), 'TICKET_CATEGORY_CREATED', 'Menambah kategori tiket ' . $this->request->getPost('ticket_name'));

        return redirect()->to('/admin/tickets?event_id=' . $eventId)->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $tcModel = new TicketCategoryModel();
        $tc      = $tcModel->find($id);
        if (!$tc) {
            return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find($tc['event_id']);
        if ($this->currentRole() === 'organizer' && (int) ($event['organizer_id'] ?? 0) !== $this->currentUserId()) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $newQuota = (int) $this->request->getPost('quota');
        $minQuota = (int) $tc['reserved_qty'] + (int) $tc['sold_qty'];
        if ($newQuota < $minQuota) {
            return redirect()->back()->with('error', "Kuota tidak boleh lebih kecil dari jumlah yang sudah direservasi/terjual ({$minQuota}).");
        }

        $tcModel->update($id, [
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => $newQuota,
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $this->normalizeDatetime($this->request->getPost('sale_start')),
            'sale_end'      => $this->normalizeDatetime($this->request->getPost('sale_end')),
        ]);

        return redirect()->back()->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $tcModel = new TicketCategoryModel();
        $tc      = $tcModel->find($id);
        if (!$tc) {
            return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
        }
        $next = $tc['status'] === 'active' ? 'inactive' : 'active';
        $tcModel->update($id, ['status' => $next]);

        return redirect()->back()->with('success', "Status kategori tiket {$tc['ticket_name']} diubah menjadi {$next}.");
    }

    public function delete(int $id)
    {
        (new TicketCategoryModel())->delete($id);
        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }

    private function normalizeDatetime($val): ?string
    {
        $s = trim((string) $val);
        if ($s === '') {
            return null;
        }
        return str_replace('T', ' ', $s) . (strlen($s) === 16 ? ':00' : '');
    }
}
