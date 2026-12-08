<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;
use App\Services\BookingService;

class EventController extends BaseController
{
    // Public: Daftar & Pencarian Acara (FR-016, FR-017)
    public function index()
    {
        (new BookingService())->releaseExpiredBookings();

        $keyword  = trim((string) $this->request->getGet('q'));
        $catSlug  = trim((string) $this->request->getGet('category'));
        $date     = trim((string) $this->request->getGet('date'));

        $events = (new EventModel())->getPublishedEvents(
            $keyword !== '' ? $keyword : null,
            $catSlug !== '' ? $catSlug : null,
            $date !== '' ? $date : null
        );

        return view('events/index', [
            'title'           => 'Jelajah Acara — TIKETIN',
            'events'          => $events,
            'categories'      => (new EventCategoryModel())->findAll(),
            'keyword'         => $keyword,
            'currentCategory' => $catSlug,
            'dateFilter'      => $date,
        ]);
    }

    // Public: Detail Acara & Pilihan Tiket (FR-026)
    public function show(string $slug)
    {
        (new BookingService())->releaseExpiredBookings();

        $event = (new EventModel())->findBySlugWithDetails($slug);
        if (!$event || ($event['status'] !== 'published' && !in_array($this->currentRole(), ['admin', 'organizer'], true))) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $ticketCategories = (new TicketCategoryModel())
            ->where('event_id', $event['id'])
            ->orderBy('price', 'ASC')
            ->findAll();

        $settings = (new \App\Models\AppSettingModel())->getAllMap();

        return view('events/show', [
            'title'            => $event['event_name'] . ' — TIKETIN',
            'event'            => $event,
            'ticketCategories' => $ticketCategories,
            'adminFee'         => (float) ($settings['admin_fee'] ?? 5000),
        ]);
    }

    // Admin / Organizer: Kelola Acara (FR-008..015)
    public function adminIndex()
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $events  = (new EventModel())->getForManagement(
            $this->currentRole(),
            $this->currentUserId(),
            $keyword !== '' ? $keyword : null
        );

        return view('admin/events/index', [
            'title'   => 'Kelola Acara — TIKETIN',
            'events'  => $events,
            'keyword' => $keyword,
        ]);
    }

    public function create()
    {
        return view('admin/events/form', [
            'title'      => 'Tambah Acara Baru — TIKETIN',
            'event'      => null,
            'categories' => (new EventCategoryModel())->findAll(),
            'organizers' => (new UserModel())->getAllWithRoles('organizer'),
        ]);
    }

    public function store()
    {
        $rules = [
            'event_name'  => 'required|min_length[4]|max_length[180]',
            'category_id' => 'required|integer',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|max_length[150]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput()->with('error', 'Format poster harus JPG, PNG, atau WebP (maks. 2MB).');
        }

        $eventName   = trim((string) $this->request->getPost('event_name'));
        $slug        = $this->generateUniqueSlug($eventName);
        $organizerId = $this->currentRole() === 'admin' && $this->request->getPost('organizer_id')
            ? (int) $this->request->getPost('organizer_id')
            : $this->currentUserId();

        $eventId = (new EventModel())->insert([
            'organizer_id' => $organizerId,
            'category_id'  => (int) $this->request->getPost('category_id'),
            'event_name'   => $eventName,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')),
            'poster'       => $posterPath ?: 'uploads/posters/poster-seminar.svg',
            'event_date'   => (string) $this->request->getPost('event_date'),
            'start_time'   => (string) $this->request->getPost('start_time'),
            'end_time'     => (string) $this->request->getPost('end_time'),
            'venue'        => trim((string) $this->request->getPost('venue')),
            'address'      => trim((string) $this->request->getPost('address')),
            'status'       => (string) $this->request->getPost('status'),
            'is_featured'  => $this->request->getPost('is_featured') ? 1 : 0,
        ], true);

        (new ActivityLogService())->log($this->currentUserId(), 'EVENT_CREATED', "Membuat acara #{$eventId}: {$eventName}");

        return redirect()->to('/admin/events')->with('success', 'Acara baru berhasil ditambahkan. Selanjutnya tambahkan kategori tiketnya.');
    }

    public function edit(int $id)
    {
        $event = (new EventModel())->find($id);
        if (!$event) {
            return redirect()->to('/admin/events')->with('error', 'Acara tidak ditemukan.');
        }
        if ($this->currentRole() === 'organizer' && (int) $event['organizer_id'] !== $this->currentUserId()) {
            return redirect()->to('/admin/events')->with('error', 'Anda hanya dapat mengubah acara milik Anda sendiri.');
        }

        return view('admin/events/form', [
            'title'      => 'Edit Acara — TIKETIN',
            'event'      => $event,
            'categories' => (new EventCategoryModel())->findAll(),
            'organizers' => (new UserModel())->getAllWithRoles('organizer'),
        ]);
    }

    public function update(int $id)
    {
        $eventModel = new EventModel();
        $event      = $eventModel->find($id);
        if (!$event) {
            return redirect()->to('/admin/events')->with('error', 'Acara tidak ditemukan.');
        }
        if ($this->currentRole() === 'organizer' && (int) $event['organizer_id'] !== $this->currentUserId()) {
            return redirect()->to('/admin/events')->with('error', 'Akses ditolak untuk acara ini.');
        }

        $rules = [
            'event_name'  => 'required|min_length[4]|max_length[180]',
            'category_id' => 'required|integer',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'venue'       => 'required|max_length[150]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput()->with('error', 'Format poster harus JPG, PNG, atau WebP (maks. 2MB).');
        }

        $data = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => trim((string) $this->request->getPost('event_name')),
            'description' => trim((string) $this->request->getPost('description')),
            'event_date'  => (string) $this->request->getPost('event_date'),
            'start_time'  => (string) $this->request->getPost('start_time'),
            'end_time'    => (string) $this->request->getPost('end_time'),
            'venue'       => trim((string) $this->request->getPost('venue')),
            'address'     => trim((string) $this->request->getPost('address')),
            'status'      => (string) $this->request->getPost('status'),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
        ];
        if ($this->currentRole() === 'admin' && $this->request->getPost('organizer_id')) {
            $data['organizer_id'] = (int) $this->request->getPost('organizer_id');
        }
        if ($posterPath) {
            $data['poster'] = $posterPath;
        }

        $eventModel->update($id, $data);
        (new ActivityLogService())->log($this->currentUserId(), 'EVENT_UPDATED', "Memperbarui acara #{$id}: {$data['event_name']}");

        return redirect()->to('/admin/events')->with('success', 'Data acara berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $eventModel = new EventModel();
        $event      = $eventModel->find($id);
        if (!$event) {
            return redirect()->to('/admin/events')->with('error', 'Acara tidak ditemukan.');
        }
        if ($this->currentRole() === 'organizer' && (int) $event['organizer_id'] !== $this->currentUserId()) {
            return redirect()->to('/admin/events')->with('error', 'Akses ditolak.');
        }

        $eventModel->delete($id); // Soft delete (PRD 8.3)
        (new ActivityLogService())->log($this->currentUserId(), 'EVENT_DELETED', "Mengarsipkan/menghapus acara #{$id}: {$event['event_name']}");

        return redirect()->to('/admin/events')->with('success', 'Acara berhasil dihapus (soft delete).');
    }

    /**
     * Upload poster aman dengan nama acak & validasi MIME type (PRD 7.3 & FR-011).
     * @return string|null|false
     */
    private function handlePosterUpload()
    {
        $file = $this->request->getFile('poster');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$file->isValid() || $file->hasMoved()) {
            return false;
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMime, true) || $file->getSizeByUnit('mb') > 2) {
            return false;
        }

        $targetDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'posters';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $randomName = $file->getRandomName();
        $file->move($targetDir, $randomName);
        return 'uploads/posters/' . $randomName;
    }

    private function generateUniqueSlug(string $name): string
    {
        $base  = url_title($name, '-', true) ?: 'event';
        $slug  = $base;
        $model = new EventModel();
        $i     = 2;
        while ($model->withDeleted()->where('slug', $slug)->first()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
