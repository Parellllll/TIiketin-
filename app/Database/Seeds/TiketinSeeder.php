<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder Data Awal TIKETIN sesuai PRD:
 * - 4 Role (Super Admin, Event Organizer, Ticket Officer, Customer)
 * - 5 Kategori Acara (Seminar & Workshop, Konser & Pertunjukan, Pendidikan, Festival & Pameran, Komunitas)
 * - 6 Acara Realistis + 15 Kategori Tiket (Early Bird, Regular, VIP)
 * - Contoh Transaksi Paid & Pending, E-Ticket dengan QR Token Unik, Check-in, dan Activity Log
 */
class TiketinSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Roles
        $roles = [
            ['id' => 1, 'role_name' => 'Super Admin',     'slug' => 'admin',     'description' => 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.'],
            ['id' => 2, 'role_name' => 'Event Organizer', 'slug' => 'organizer', 'description' => 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan acara yang ditugaskan.'],
            ['id' => 3, 'role_name' => 'Ticket Officer',  'slug' => 'officer',   'description' => 'Memindai QR Code, memvalidasi tiket, dan memeriksa status kehadiran.'],
            ['id' => 4, 'role_name' => 'Customer',        'slug' => 'customer',  'description' => 'Mencari acara, memesan tiket, membayar, mengunduh e-ticket, dan melihat riwayat.'],
        ];
        foreach ($roles as $r) {
            if (!$this->db->table('roles')->where('slug', $r['slug'])->get()->getRow()) {
                $this->db->table('roles')->insert($r);
            }
        }

        // 2. Users (Password semua akun demo: password123)
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $users = [
            ['id' => 1, 'role_id' => 1, 'name' => 'Admin TIKETIN',     'email' => 'admin@tiketin.id',     'password' => $hash, 'phone' => '08110000001', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'role_id' => 2, 'name' => 'Nusantara Events',  'email' => 'organizer@tiketin.id', 'password' => $hash, 'phone' => '08110000002', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'role_id' => 3, 'name' => 'Hendra Check-In',   'email' => 'officer@tiketin.id',   'password' => $hash, 'phone' => '08110000003', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'role_id' => 4, 'name' => 'Raka Pratama',      'email' => 'customer@tiketin.id',  'password' => $hash, 'phone' => '081234567890', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'role_id' => 4, 'name' => 'Nadia Kusuma',      'email' => 'nadia@tiketin.id',     'password' => $hash, 'phone' => '081298765432', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        foreach ($users as $u) {
            if (!$this->db->table('users')->where('email', $u['email'])->get()->getRow()) {
                $this->db->table('users')->insert($u);
            }
        }

        // 3. Event Categories (5 jenis tiket sesuai PRD 1.3 & soal PBKK)
        $categories = [
            ['id' => 1, 'category_name' => 'Seminar & Workshop',     'slug' => 'seminar-workshop',     'icon' => 'bi-easel2',        'description' => 'Seminar teknologi, bisnis, karier, dan pelatihan praktik intensif.'],
            ['id' => 2, 'category_name' => 'Konser & Pertunjukan',   'slug' => 'konser-pertunjukan',   'icon' => 'bi-music-note-beamed', 'description' => 'Konser musik langsung, teater, stand-up comedy, dan seni panggung.'],
            ['id' => 3, 'category_name' => 'Kegiatan Pendidikan',    'slug' => 'kegiatan-pendidikan',  'icon' => 'bi-mortarboard',   'description' => 'Kuliah umum, olimpiade, bootcamps, dan simposium akademik.'],
            ['id' => 4, 'category_name' => 'Festival & Pameran',     'slug' => 'festival-pameran',     'icon' => 'bi-stars',         'description' => 'Festival budaya, kuliner, pameran teknologi, dan eksibisi kreatif.'],
            ['id' => 5, 'category_name' => 'Kegiatan Komunitas',     'slug' => 'kegiatan-komunitas',   'icon' => 'bi-people',        'description' => 'Meetup developer, olahraga komunitas, bazar lokal, dan networking.'],
        ];
        foreach ($categories as $c) {
            if (!$this->db->table('event_categories')->where('slug', $c['slug'])->get()->getRow()) {
                $this->db->table('event_categories')->insert($c);
            }
        }

        // 4. Events
        $events = [
            [
                'id'           => 1,
                'organizer_id' => 2,
                'category_id'  => 1,
                'event_name'   => 'Indonesia Web Architecture & CodeIgniter Summit 2026',
                'slug'         => 'indonesia-web-architecture-ci-summit-2026',
                'description'  => 'Konferensi dan workshop intensif membahas arsitektur web modern PHP 8.2+, CodeIgniter 4 Service Layer, optimasi MySQL, keamanan transaksi, hingga deployment skala produksi bersama praktisi industri.',
                'poster'       => 'uploads/posters/poster-seminar.svg',
                'event_date'   => '2026-12-20',
                'start_time'   => '09:00:00',
                'end_time'     => '17:00:00',
                'venue'        => 'Graha Sepuluh Nopember ITS',
                'address'      => 'Jl. Teknik Kimia, Keputih, Sukolilo, Surabaya',
                'status'       => 'published',
                'is_featured'  => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 2,
                'organizer_id' => 2,
                'category_id'  => 2,
                'event_name'   => 'Harmoni Nusantara Live Orchestra & Indie Concert',
                'slug'         => 'harmoni-nusantara-live-concert-2026',
                'description'  => 'Malam pertunjukan musik lintas genre memadukan orkestra simfoni dengan musisi indie papan atas Indonesia. Dilengkapi tata cahaya spektakuler dan zona kuliner.',
                'poster'       => 'uploads/posters/poster-konser.svg',
                'event_date'   => '2026-12-27',
                'start_time'   => '18:30:00',
                'end_time'     => '22:30:00',
                'venue'        => 'Dyandra Convention Center',
                'address'      => 'Jl. Basuki Rahmat No. 93-105, Surabaya',
                'status'       => 'published',
                'is_featured'  => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 3,
                'organizer_id' => 2,
                'category_id'  => 3,
                'event_name'   => 'National AI & Data Science Bootcamp Symposium',
                'slug'         => 'national-ai-data-science-symposium',
                'description'  => 'Simposium pendidikan tinggi dan praktik langsung machine learning, rekayasa data, dan etika AI untuk mahasiswa, peneliti, serta dosen.',
                'poster'       => 'uploads/posters/poster-pendidikan.svg',
                'event_date'   => '2027-01-10',
                'start_time'   => '08:30:00',
                'end_time'     => '16:00:00',
                'venue'        => 'Auditorium Tower 2 Informatika',
                'address'      => 'Kampus Sukolilo, Surabaya',
                'status'       => 'published',
                'is_featured'  => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 4,
                'organizer_id' => 2,
                'category_id'  => 4,
                'event_name'   => 'Surabaya Creative Tech & Startup Expo 2027',
                'slug'         => 'surabaya-creative-tech-expo-2027',
                'description'  => 'Pameran 80+ startup digital, produk kreatif lokal, demo perangkat IoT, dan sesi pitching investor selama akhir pekan.',
                'poster'       => 'uploads/posters/poster-festival.svg',
                'event_date'   => '2027-01-18',
                'start_time'   => '10:00:00',
                'end_time'     => '21:00:00',
                'venue'        => 'Grand City Convex Surabaya',
                'address'      => 'Jl. Walikota Mustajab No. 1, Surabaya',
                'status'       => 'published',
                'is_featured'  => 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 5,
                'organizer_id' => 2,
                'category_id'  => 5,
                'event_name'   => 'East Java Fullstack Developer Meetup #18',
                'slug'         => 'east-java-fullstack-dev-meetup-18',
                'description'  => 'Kumpul santai komunitas pengembang web Jawa Timur: lightning talks, code review terbuka, dan sesi networking karier.',
                'poster'       => 'uploads/posters/poster-komunitas.svg',
                'event_date'   => '2027-01-24',
                'start_time'   => '13:00:00',
                'end_time'     => '17:30:00',
                'venue'        => 'Koridor Coworking Space',
                'address'      => 'Gedung Siola Lt. 3, Jl. Tunjungan, Surabaya',
                'status'       => 'published',
                'is_featured'  => 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'id'           => 6,
                'organizer_id' => 2,
                'category_id'  => 1,
                'event_name'   => 'UI/UX Product Design Intensive Workshop',
                'slug'         => 'uiux-product-design-workshop-2027',
                'description'  => 'Belajar menyusun Design System, usability testing, dan handoff ke tim engineering dari studi kasus produk digital nyata.',
                'poster'       => 'uploads/posters/poster-seminar.svg',
                'event_date'   => '2027-02-02',
                'start_time'   => '09:00:00',
                'end_time'     => '16:30:00',
                'venue'        => 'Hotel JW Marriott Ballroom',
                'address'      => 'Jl. Embong Malang No. 85-89, Surabaya',
                'status'       => 'published',
                'is_featured'  => 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ];
        foreach ($events as $ev) {
            if (!$this->db->table('events')->where('slug', $ev['slug'])->get()->getRow()) {
                $this->db->table('events')->insert($ev);
            }
        }

        // 5. Ticket Categories
        $saleStart = '2026-11-01 00:00:00';
        $saleEnd   = '2027-03-01 23:59:59';
        $ticketCategories = [
            // Event 1
            ['id' => 1,  'event_id' => 1, 'ticket_name' => 'Early Bird',  'description' => 'Akses seluruh sesi + e-sertifikat',                      'price' => 125000, 'quota' => 50,  'reserved_qty' => 0, 'sold_qty' => 2, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2,  'event_id' => 1, 'ticket_name' => 'Regular',     'description' => 'Akses seminar + workshop kit + makan siang',             'price' => 175000, 'quota' => 120, 'reserved_qty' => 1, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3,  'event_id' => 1, 'ticket_name' => 'VIP',         'description' => 'Baris depan + networking dinner bersama pembicara',      'price' => 350000, 'quota' => 30,  'reserved_qty' => 0, 'sold_qty' => 1, 'max_per_order' => 3, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            // Event 2
            ['id' => 4,  'event_id' => 2, 'ticket_name' => 'Festival',    'description' => 'Area standing festival utama',                           'price' => 200000, 'quota' => 300, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5,  'event_id' => 2, 'ticket_name' => 'Regular',     'description' => 'Tribune duduk reguler',                                  'price' => 250000, 'quota' => 150, 'reserved_qty' => 0, 'sold_qty' => 2, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6,  'event_id' => 2, 'ticket_name' => 'VIP',         'description' => 'VIP Lounge + Fast Track Gate + Merchandise',             'price' => 500000, 'quota' => 50,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            // Event 3
            ['id' => 7,  'event_id' => 3, 'ticket_name' => 'Mahasiswa',   'description' => 'Khusus pelajar & mahasiswa (tunjukkan KTM)',             'price' => 75000,  'quota' => 150, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8,  'event_id' => 3, 'ticket_name' => 'Umum',        'description' => 'Akses penuh + modul dataset + sertifikat',               'price' => 150000, 'quota' => 100, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 5, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            // Event 4
            ['id' => 9,  'event_id' => 4, 'ticket_name' => '1-Day Pass',  'description' => 'Tiket masuk pameran 1 hari penuh',                       'price' => 50000,  'quota' => 400, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 6, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'event_id' => 4, 'ticket_name' => 'All Access',  'description' => 'Pameran + akses panggung pitching investor',             'price' => 180000, 'quota' => 100, 'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            // Event 5
            ['id' => 11, 'event_id' => 5, 'ticket_name' => 'Community Pass', 'description' => 'Akses meetup + kopi & snack ringan',                  'price' => 35000,  'quota' => 80,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'event_id' => 5, 'ticket_name' => 'Supporter',      'description' => 'Community Pass + T-Shirt eksklusif komunitas',        'price' => 120000, 'quota' => 30,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 3, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            // Event 6
            ['id' => 13, 'event_id' => 6, 'ticket_name' => 'Early Bird',  'description' => 'Workshop 1 hari + template Figma Design System',         'price' => 190000, 'quota' => 40,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 3, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'event_id' => 6, 'ticket_name' => 'Regular',     'description' => 'Workshop + makan siang + review portofolio',             'price' => 275000, 'quota' => 60,  'reserved_qty' => 0, 'sold_qty' => 0, 'max_per_order' => 4, 'sale_start' => $saleStart, 'sale_end' => $saleEnd, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ];
        foreach ($ticketCategories as $tc) {
            if (!$this->db->table('ticket_categories')->where('id', $tc['id'])->get()->getRow()) {
                $this->db->table('ticket_categories')->insert($tc);
            }
        }

        // 6. Assign Officer (user 3) to Events 1..6
        for ($evId = 1; $evId <= 6; $evId++) {
            $exists = $this->db->table('event_officers')->where(['event_id' => $evId, 'officer_id' => 3])->get()->getRow();
            if (!$exists) {
                $this->db->table('event_officers')->insert([
                    'event_id'    => $evId,
                    'officer_id'  => 3,
                    'assigned_at' => $now,
                ]);
            }
        }

        // 7. Sample Bookings, Payments, E-Tickets & Check-in
        if (!$this->db->table('bookings')->where('booking_code', 'TKT-20261202-0001')->get()->getRow()) {
            // Booking 1: Paid (2 Early Bird Event 1) -> 1 Used, 1 Valid
            $this->db->table('bookings')->insert([
                'id'             => 1,
                'booking_code'   => 'TKT-20261202-0001',
                'user_id'        => 4,
                'event_id'       => 1,
                'customer_name'  => 'Raka Pratama',
                'customer_email' => 'customer@tiketin.id',
                'customer_phone' => '081234567890',
                'booking_date'   => $now,
                'subtotal'       => 250000,
                'admin_fee'      => 5000,
                'discount'       => 0,
                'total_amount'   => 255000,
                'status'         => 'Paid',
                'expired_at'     => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $this->db->table('booking_items')->insert([
                'id'                 => 1,
                'booking_id'         => 1,
                'ticket_category_id' => 1,
                'quantity'           => 2,
                'unit_price'         => 125000,
                'subtotal'           => 250000,
            ]);
            $this->db->table('payments')->insert([
                'id'                => 1,
                'booking_id'        => 1,
                'payment_reference' => 'PAY-20261202-0001',
                'payment_method'    => 'QRIS',
                'amount'            => 255000,
                'payment_status'    => 'Paid',
                'paid_at'           => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $this->db->table('e_tickets')->insertBatch([
                [
                    'id'              => 1,
                    'booking_item_id' => 1,
                    'ticket_code'     => 'ETK-20261202-A101',
                    'attendee_name'   => 'Raka Pratama',
                    'attendee_email'  => 'customer@tiketin.id',
                    'qr_token'        => 'a1b2c3d4e5f60718293a4b5c6d7e8f01',
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ],
                [
                    'id'              => 2,
                    'booking_item_id' => 1,
                    'ticket_code'     => 'ETK-20261202-A102',
                    'attendee_name'   => 'Raka Pratama (Tamu 2)',
                    'attendee_email'  => 'customer@tiketin.id',
                    'qr_token'        => 'f0e1d2c3b4a5968778695a4b3c2d1e02',
                    'status'          => 'Used',
                    'issued_at'       => $now,
                ],
            ]);
            $this->db->table('check_ins')->insert([
                'e_ticket_id'  => 2,
                'officer_id'   => 3,
                'checkin_time' => $now,
                'status'       => 'Success',
                'notes'        => 'Check-in valid di Gate Utama',
            ]);

            // Booking 2: Paid (2 Regular Event 2 - Nadia)
            $this->db->table('bookings')->insert([
                'id'             => 2,
                'booking_code'   => 'TKT-20261202-0002',
                'user_id'        => 5,
                'event_id'       => 2,
                'customer_name'  => 'Nadia Kusuma',
                'customer_email' => 'nadia@tiketin.id',
                'customer_phone' => '081298765432',
                'booking_date'   => $now,
                'subtotal'       => 500000,
                'admin_fee'      => 5000,
                'discount'       => 0,
                'total_amount'   => 505000,
                'status'         => 'Paid',
                'expired_at'     => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $this->db->table('booking_items')->insert([
                'id'                 => 2,
                'booking_id'         => 2,
                'ticket_category_id' => 5,
                'quantity'           => 2,
                'unit_price'         => 250000,
                'subtotal'           => 500000,
            ]);
            $this->db->table('payments')->insert([
                'id'                => 2,
                'booking_id'        => 2,
                'payment_reference' => 'PAY-20261202-0002',
                'payment_method'    => 'Virtual Account BCA',
                'amount'            => 505000,
                'payment_status'    => 'Paid',
                'paid_at'           => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $this->db->table('e_tickets')->insertBatch([
                [
                    'id'              => 3,
                    'booking_item_id' => 2,
                    'ticket_code'     => 'ETK-20261202-B201',
                    'attendee_name'   => 'Nadia Kusuma',
                    'attendee_email'  => 'nadia@tiketin.id',
                    'qr_token'        => '11223344556677889900aabbccddeeff',
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ],
                [
                    'id'              => 4,
                    'booking_item_id' => 2,
                    'ticket_code'     => 'ETK-20261202-B202',
                    'attendee_name'   => 'Nadia Kusuma (Tamu 2)',
                    'attendee_email'  => 'nadia@tiketin.id',
                    'qr_token'        => 'ffeeddccbbaa00998877665544332211',
                    'status'          => 'Valid',
                    'issued_at'       => $now,
                ],
            ]);

            // Booking 3: Pending (1 Regular Event 1 - Raka, reserved_qty = 1)
            $this->db->table('bookings')->insert([
                'id'             => 3,
                'booking_code'   => 'TKT-20261202-0003',
                'user_id'        => 4,
                'event_id'       => 1,
                'customer_name'  => 'Raka Pratama',
                'customer_email' => 'customer@tiketin.id',
                'customer_phone' => '081234567890',
                'booking_date'   => $now,
                'subtotal'       => 175000,
                'admin_fee'      => 5000,
                'discount'       => 0,
                'total_amount'   => 180000,
                'status'         => 'Pending',
                'expired_at'     => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $this->db->table('booking_items')->insert([
                'id'                 => 3,
                'booking_id'         => 3,
                'ticket_category_id' => 2,
                'quantity'           => 1,
                'unit_price'         => 175000,
                'subtotal'           => 175000,
            ]);

            // Booking 4: Paid (1 VIP Event 1 - Nadia)
            $this->db->table('bookings')->insert([
                'id'             => 4,
                'booking_code'   => 'TKT-20261202-0004',
                'user_id'        => 5,
                'event_id'       => 1,
                'customer_name'  => 'Nadia Kusuma',
                'customer_email' => 'nadia@tiketin.id',
                'customer_phone' => '081298765432',
                'booking_date'   => $now,
                'subtotal'       => 350000,
                'admin_fee'      => 5000,
                'discount'       => 0,
                'total_amount'   => 355000,
                'status'         => 'Paid',
                'expired_at'     => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $this->db->table('booking_items')->insert([
                'id'                 => 4,
                'booking_id'         => 4,
                'ticket_category_id' => 3,
                'quantity'           => 1,
                'unit_price'         => 350000,
                'subtotal'           => 350000,
            ]);
            $this->db->table('payments')->insert([
                'id'                => 3,
                'booking_id'        => 4,
                'payment_reference' => 'PAY-20261202-0004',
                'payment_method'    => 'E-Wallet GoPay',
                'amount'            => 355000,
                'payment_status'    => 'Paid',
                'paid_at'           => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $this->db->table('e_tickets')->insert([
                'id'              => 5,
                'booking_item_id' => 4,
                'ticket_code'     => 'ETK-20261202-C301',
                'attendee_name'   => 'Nadia Kusuma',
                'attendee_email'  => 'nadia@tiketin.id',
                'qr_token'        => '99887766554433221100ffeeddccbbaa',
                'status'          => 'Valid',
                'issued_at'       => $now,
            ]);
        }

        // 8. Default App Settings
        $settings = [
            ['setting_key' => 'app_name',               'setting_value' => 'TIKETIN', 'updated_at' => $now],
            ['setting_key' => 'admin_fee',              'setting_value' => '5000',    'updated_at' => $now],
            ['setting_key' => 'booking_expiry_minutes', 'setting_value' => '15',      'updated_at' => $now],
            ['setting_key' => 'bank_account_info',      'setting_value' => 'Bank BCA 0884129901 a.n. PT TIKETIN Indonesia', 'updated_at' => $now],
            ['setting_key' => 'contact_email',          'setting_value' => 'support@tiketin.id', 'updated_at' => $now],
        ];
        foreach ($settings as $st) {
            if (!$this->db->table('app_settings')->where('setting_key', $st['setting_key'])->get()->getRow()) {
                $this->db->table('app_settings')->insert($st);
            }
        }

        // 9. Activity Log awal
        if ($this->db->table('activity_logs')->countAllResults() === 0) {
            $this->db->table('activity_logs')->insert([
                'user_id'     => 1,
                'activity'    => 'SYSTEM_SEED',
                'description' => 'Inisialisasi data awal TIKETIN selesai.',
                'ip_address'  => '127.0.0.1',
                'created_at'  => $now,
            ]);
        }
    }
}
