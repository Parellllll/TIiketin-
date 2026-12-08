<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table         = 'check_ins';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['e_ticket_id', 'officer_id', 'checkin_time', 'status', 'notes'];

    public function getRecentLogs(string $roleSlug, int $userId, ?int $eventId = null, int $limit = 50): array
    {
        $builder = $this->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, e_tickets.attendee_email, ticket_categories.ticket_name, events.id as event_id, events.event_name, users.name as officer_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = check_ins.officer_id')
            ->orderBy('check_ins.id', 'DESC')
            ->limit($limit);

        if ($roleSlug === 'organizer') {
            $builder->where('events.organizer_id', $userId);
        } elseif ($roleSlug === 'officer') {
            $builder->join('event_officers', 'event_officers.event_id = events.id')
                ->where('event_officers.officer_id', $userId);
        }
        if ($eventId) {
            $builder->where('events.id', $eventId);
        }

        return $builder->findAll();
    }
}
