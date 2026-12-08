<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migrasi Skema Database TIKETIN (13 Tabel PRD + password_resets + app_settings)
 * Kompatibel dengan MySQL 8 / MariaDB dan SQLite3 (testing).
 */
class CreateTiketinTables extends Migration
{
    public function up()
    {
        // 1. roles
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('roles', true);

        // 2. users
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role_id');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('users', true);

        // 2b. password_resets (FR-004 Lupa & Reset Password)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'token'      => ['type' => 'VARCHAR', 'constraint' => 128],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('email');
        $this->forge->addUniqueKey('token');
        $this->forge->createTable('password_resets', true);

        // 3. event_categories
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'icon'          => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'bi-calendar-event'],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('event_categories', true);

        // 4. events
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'organizer_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'category_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'event_name'   => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'poster'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'event_date'   => ['type' => 'DATE'],
            'start_time'   => ['type' => 'TIME'],
            'end_time'     => ['type' => 'TIME'],
            'venue'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'address'      => ['type' => 'TEXT', 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published'],
            'is_featured'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('organizer_id');
        $this->forge->addKey('category_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('organizer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'event_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('events', true);

        // 5. ticket_categories
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'event_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'ticket_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reserved_qty'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'sold_qty'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'max_per_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'sale_start'    => ['type' => 'DATETIME', 'null' => true],
            'sale_end'      => ['type' => 'DATETIME', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('event_id');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ticket_categories', true);

        // 6. bookings
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'booking_code'    => ['type' => 'VARCHAR', 'constraint' => 40],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'event_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'customer_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'customer_phone'  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'booking_date'    => ['type' => 'DATETIME'],
            'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'admin_fee'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'discount'        => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'expired_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('bookings', true);

        // 7. booking_items
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'booking_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'ticket_category_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'quantity'           => ['type' => 'INT', 'constraint' => 11],
            'unit_price'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal'           => ['type' => 'DECIMAL', 'constraint' => '12,2'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('booking_id');
        $this->forge->addKey('ticket_category_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('booking_items', true);

        // 8. payments
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'booking_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 80],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_status'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'sender_name'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'sender_bank'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'sender_account'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'proof_file'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verified_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payments', true);

        // 9. e_tickets
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'booking_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'ticket_code'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'attendee_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'attendee_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'qr_token'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Valid'],
            'issued_at'       => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('e_tickets', true);

        // 10. check_ins
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'e_ticket_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Success'],
            'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addKey('officer_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('check_ins', true);

        // 11. payment_logs
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'payment_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 100],
            'payload'          => ['type' => 'TEXT'],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'processed_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('gateway_event_id');
        $this->forge->addKey('payment_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payment_logs', true);

        // 12. activity_logs
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'activity'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('activity_logs', true);

        // 13. event_officers
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'event_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'officer_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assigned_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['event_id', 'officer_id']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('event_officers', true);

        // 14. app_settings (untuk halaman Settings Admin - PRD 9.3)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 80],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('app_settings', true);
    }

    public function down()
    {
        $tables = [
            'app_settings',
            'event_officers',
            'activity_logs',
            'payment_logs',
            'check_ins',
            'e_tickets',
            'payments',
            'booking_items',
            'bookings',
            'ticket_categories',
            'events',
            'event_categories',
            'password_resets',
            'users',
            'roles',
        ];
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
