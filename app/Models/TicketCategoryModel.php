<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'event_id', 'ticket_name', 'description', 'price', 'quota',
        'reserved_qty', 'sold_qty', 'max_per_order', 'sale_start', 'sale_end', 'status',
    ];

    public static function availableQty(array $tc): int
    {
        return max(0, (int) $tc['quota'] - (int) $tc['reserved_qty'] - (int) $tc['sold_qty']);
    }

    public static function isOnSale(array $tc): bool
    {
        if (($tc['status'] ?? '') !== 'active') {
            return false;
        }
        if (self::availableQty($tc) <= 0) {
            return false;
        }
        $now = time();
        if (!empty($tc['sale_start']) && strtotime($tc['sale_start']) > $now) {
            return false;
        }
        if (!empty($tc['sale_end']) && strtotime($tc['sale_end']) < $now) {
            return false;
        }
        return true;
    }
}
