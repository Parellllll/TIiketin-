<?php

namespace App\Services;

use App\Models\AppSettingModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class BookingService
{
    /**
     * Membatalkan booking Pending yang sudah melewati expired_at
     * dan mengembalikan reserved_qty secara atomik (PRD 4.4 FR-034 & 8.4).
     */
    public function releaseExpiredBookings(): int
    {
        $db           = \Config\Database::connect();
        $bookingModel = new BookingModel();
        $itemModel    = new BookingItemModel();
        $now          = date('Y-m-d H:i:s');

        $expired = $bookingModel
            ->where('status', 'Pending')
            ->where('expired_at <', $now)
            ->findAll();

        $count = 0;
        foreach ($expired as $booking) {
            $db->transBegin();
            try {
                // Pastikan status masih Pending saat update
                $db->table('bookings')
                    ->where('id', $booking['id'])
                    ->where('status', 'Pending')
                    ->update(['status' => 'Expired', 'updated_at' => $now]);

                if ($db->affectedRows() === 1) {
                    $items = $itemModel->where('booking_id', $booking['id'])->findAll();
                    foreach ($items as $item) {
                        $qty = (int) $item['quantity'];
                        $tc  = $db->table('ticket_categories')->where('id', $item['ticket_category_id'])->get()->getRowArray();
                        if ($tc) {
                            $newReserved = max(0, (int) $tc['reserved_qty'] - $qty);
                            $db->table('ticket_categories')
                                ->where('id', $tc['id'])
                                ->update(['reserved_qty' => $newReserved, 'updated_at' => $now]);
                        }
                    }

                    // Tandai payment Pending terkait sebagai Expired
                    $db->table('payments')
                        ->where('booking_id', $booking['id'])
                        ->where('payment_status', 'Pending')
                        ->update(['payment_status' => 'Expired', 'updated_at' => $now]);

                    $count++;
                }

                $db->transCommit();
            } catch (\Throwable $e) {
                $db->transRollback();
            }
        }

        return $count;
    }

    /**
     * Membuat booking baru + reservasi stok secara atomik dengan DB transaction & locking (PRD 8.3, 8.4, 11.1).
     *
     * @param array<int,int> $quantities Map [ticket_category_id => quantity]
     */
    public function createBooking(int $userId, int $eventId, array $quantities, array $customerInfo): array
    {
        $this->releaseExpiredBookings();

        $filtered = [];
        foreach ($quantities as $tcId => $qty) {
            $q = (int) $qty;
            if ($q > 0) {
                $filtered[(int) $tcId] = $q;
            }
        }
        if ($filtered === []) {
            throw new \RuntimeException('Pilih minimal 1 tiket untuk melanjutkan pemesanan.');
        }

        $event = (new EventModel())->where('status', 'published')->find($eventId);
        if (!$event) {
            throw new \RuntimeException('Acara tidak ditemukan atau belum dipublikasikan.');
        }

        $settings      = (new AppSettingModel())->getAllMap();
        $adminFee      = (float) ($settings['admin_fee'] ?? env('tiketin.adminFee', 5000));
        $expiryMinutes = max(5, (int) ($settings['booking_expiry_minutes'] ?? env('tiketin.bookingExpiryMinutes', 15)));

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $isMySql = stripos($db->DBDriver, 'MySQL') !== false;

        $db->transBegin();
        try {
            $subtotal       = 0.0;
            $preparedItems  = [];

            foreach ($filtered as $tcId => $qty) {
                // Locking row untuk mencegah overselling (PRD 8.3 & 8.4)
                if ($isMySql) {
                    $tc = $db->query(
                        'SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                        [$tcId, $eventId]
                    )->getRowArray();
                } else {
                    $tc = $db->table('ticket_categories')
                        ->where('id', $tcId)
                        ->where('event_id', $eventId)
                        ->where('deleted_at', null)
                        ->get()->getRowArray();
                }

                if (!$tc) {
                    throw new \RuntimeException('Kategori tiket tidak valid untuk acara ini.');
                }
                if ($tc['status'] !== 'active') {
                    throw new \RuntimeException("Kategori tiket {$tc['ticket_name']} sedang tidak aktif.");
                }
                if (!empty($tc['sale_start']) && strtotime($tc['sale_start']) > time()) {
                    throw new \RuntimeException("Penjualan tiket {$tc['ticket_name']} belum dibuka.");
                }
                if (!empty($tc['sale_end']) && strtotime($tc['sale_end']) < time()) {
                    throw new \RuntimeException("Periode penjualan tiket {$tc['ticket_name']} telah berakhir.");
                }
                if ($qty > (int) $tc['max_per_order']) {
                    throw new \RuntimeException("Maksimal pembelian untuk {$tc['ticket_name']} adalah {$tc['max_per_order']} tiket per pesanan.");
                }

                $available = TicketCategoryModel::availableQty($tc);
                if ($qty > $available) {
                    throw new \RuntimeException("Stok tiket {$tc['ticket_name']} tidak mencukupi (tersisa {$available} tiket).");
                }

                // Reservasi stok
                $db->table('ticket_categories')
                    ->where('id', $tcId)
                    ->update([
                        'reserved_qty' => (int) $tc['reserved_qty'] + $qty,
                        'updated_at'   => $now,
                    ]);

                $unitPrice = (float) $tc['price'];
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'ticket_category_id' => $tcId,
                    'quantity'           => $qty,
                    'unit_price'         => $unitPrice,
                    'subtotal'           => $lineTotal,
                ];
            }

            $discount    = 0.0;
            $totalAmount = max(0, $subtotal + $adminFee - $discount);
            $bookingCode = 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $expiredAt   = date('Y-m-d H:i:s', strtotime("+{$expiryMinutes} minutes"));

            $bookingModel = new BookingModel();
            $bookingId    = $bookingModel->insert([
                'booking_code'   => $bookingCode,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'customer_name'  => trim((string) ($customerInfo['name'] ?? '')),
                'customer_email' => trim((string) ($customerInfo['email'] ?? '')),
                'customer_phone' => trim((string) ($customerInfo['phone'] ?? '')),
                'booking_date'   => $now,
                'subtotal'       => $subtotal,
                'admin_fee'      => $adminFee,
                'discount'       => $discount,
                'total_amount'   => $totalAmount,
                'status'         => 'Pending',
                'expired_at'     => $expiredAt,
            ], true);

            $itemModel = new BookingItemModel();
            foreach ($preparedItems as $item) {
                $item['booking_id'] = $bookingId;
                $itemModel->insert($item);
            }

            $db->transCommit();

            (new ActivityLogService())->log($userId, 'BOOKING_CREATED', "Membuat booking {$bookingCode} senilai " . rupiah($totalAmount));

            return $bookingModel->find($bookingId);
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Membatalkan booking Pending dan melepas stok reserved_qty.
     */
    public function cancelBooking(int $bookingId, int $actorId, string $roleSlug): void
    {
        $bookingModel = new BookingModel();
        $booking      = $bookingModel->find($bookingId);
        if (!$booking) {
            throw new \RuntimeException('Booking tidak ditemukan.');
        }
        if ($roleSlug === 'customer' && (int) $booking['user_id'] !== $actorId) {
            throw new \RuntimeException('Anda tidak berhak membatalkan booking ini.');
        }
        if ($booking['status'] !== 'Pending') {
            throw new \RuntimeException('Hanya booking berstatus Pending yang dapat dibatalkan.');
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table('bookings')
                ->where('id', $bookingId)
                ->where('status', 'Pending')
                ->update(['status' => 'Cancelled', 'updated_at' => $now]);

            if ($db->affectedRows() === 1) {
                $items = (new BookingItemModel())->where('booking_id', $bookingId)->findAll();
                foreach ($items as $item) {
                    $tc = $db->table('ticket_categories')->where('id', $item['ticket_category_id'])->get()->getRowArray();
                    if ($tc) {
                        $db->table('ticket_categories')
                            ->where('id', $tc['id'])
                            ->update([
                                'reserved_qty' => max(0, (int) $tc['reserved_qty'] - (int) $item['quantity']),
                                'updated_at'   => $now,
                            ]);
                    }
                }
                $db->table('payments')
                    ->where('booking_id', $bookingId)
                    ->where('payment_status', 'Pending')
                    ->update(['payment_status' => 'Failed', 'updated_at' => $now]);
            }

            $db->transCommit();
            (new ActivityLogService())->log($actorId, 'BOOKING_CANCELLED', "Booking {$booking['booking_code']} dibatalkan & stok dilepas.");
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
