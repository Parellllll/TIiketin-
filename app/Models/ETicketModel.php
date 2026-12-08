<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table         = 'e_tickets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email',
        'qr_token', 'status', 'issued_at',
    ];

    public function getFullByUser(int $userId): array
    {
        return $this->select('e_tickets.*, booking_items.unit_price, ticket_categories.ticket_name, bookings.booking_code, bookings.user_id, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', $userId)
            ->orderBy('e_tickets.id', 'DESC')
            ->findAll();
    }

    public function getFullByCode(string $ticketCode): ?array
    {
        return $this->select('e_tickets.*, booking_items.unit_price, ticket_categories.ticket_name, bookings.booking_code, bookings.user_id, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('e_tickets.ticket_code', $ticketCode)
            ->first();
    }

    public function findByQrOrCode(string $input): ?array
    {
        return $this->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.venue, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->groupStart()
                ->where('e_tickets.qr_token', $input)
                ->orWhere('e_tickets.ticket_code', $input)
            ->groupEnd()
            ->first();
    }

    public function getForManagement(string $roleSlug, int $userId, ?int $eventId = null): array
    {
        $builder = $this->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, bookings.status as booking_status, events.id as event_id, events.event_name, events.event_date, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('e_tickets.id', 'DESC');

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
