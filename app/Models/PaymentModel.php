<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_id', 'payment_reference', 'payment_method', 'amount',
        'payment_status', 'sender_name', 'sender_bank', 'sender_account',
        'proof_file', 'verified_by', 'paid_at',
    ];

    public function getForManagement(string $roleSlug, int $userId, ?string $status = null): array
    {
        $builder = $this->select('payments.*, bookings.booking_code, bookings.customer_name, bookings.status as booking_status, events.event_name, events.organizer_id')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('payments.id', 'DESC');

        if ($roleSlug === 'organizer') {
            $builder->where('events.organizer_id', $userId);
        }
        if ($status) {
            $builder->where('payments.payment_status', $status);
        }

        return $builder->findAll();
    }
}
