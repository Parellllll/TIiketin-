<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'customer_name', 'customer_email',
        'customer_phone', 'booking_date', 'subtotal', 'admin_fee', 'discount',
        'total_amount', 'status', 'expired_at',
    ];

    public function getWithEventByCode(string $code): ?array
    {
        return $this->select('bookings.*, events.event_name, events.slug as event_slug, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.organizer_id, events.poster')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.booking_code', $code)
            ->first();
    }

    public function getByUser(int $userId): array
    {
        return $this->select('bookings.*, events.event_name, events.slug as event_slug, events.event_date, events.venue')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.id', 'DESC')
            ->findAll();
    }

    public function getForManagement(string $roleSlug, int $userId, ?string $status = null, ?int $eventId = null): array
    {
        $builder = $this->select('bookings.*, events.event_name, events.event_date, events.organizer_id, users.name as account_name')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->orderBy('bookings.id', 'DESC');

        if ($roleSlug === 'organizer') {
            $builder->where('events.organizer_id', $userId);
        }
        if ($status) {
            $builder->where('bookings.status', $status);
        }
        if ($eventId) {
            $builder->where('bookings.event_id', $eventId);
        }

        return $builder->findAll();
    }
}
