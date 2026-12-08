<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingItemModel extends Model
{
    protected $table         = 'booking_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['booking_id', 'ticket_category_id', 'quantity', 'unit_price', 'subtotal'];

    public function getByBooking(int $bookingId): array
    {
        return $this->select('booking_items.*, ticket_categories.ticket_name')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_items.booking_id', $bookingId)
            ->findAll();
    }
}
