<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;

class UserController extends BaseController
{
    public function index()
    {
        $roleFilter = trim((string) $this->request->getGet('role'));
        $keyword    = trim((string) $this->request->getGet('q'));

        $db          = \Config\Database::connect();
        $assignments = $db->table('event_officers eo')
            ->select('eo.id, eo.assigned_at, e.event_name, u.name as officer_name, u.email as officer_email')
            ->join('events e', 'e.id = eo.event_id')
            ->join('users u', 'u.id = eo.officer_id')
            ->orderBy('eo.id', 'DESC')
            ->get()->getResultArray();

        return view('admin/users/index', [
            'title'       => 'Kelola Pengguna & Penugasan Petugas — TIKETIN',
            'users'       => (new UserModel())->getAllWithRoles($roleFilter !== '' ? $roleFilter : null, $keyword !== '' ? $keyword : null),
            'roles'       => (new RoleModel())->findAll(),
            'officers'    => (new UserModel())->getAllWithRoles('officer'),
            'events'      => (new EventModel())->orderBy('id', 'DESC')->findAll(),
            'assignments' => $assignments,
            'roleFilter'  => $roleFilter,
            'keyword'     => $keyword,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'role_id'  => 'required|integer',
            'password' => 'required|min_length[6]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        (new UserModel())->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => $email,
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);

        (new ActivityLogService())->log($this->currentUserId(), 'USER_CREATED', "Menambah akun pengguna {$email}");

        return redirect()->to('/admin/users')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $userModel = new UserModel();
        if (!$userModel->find($id)) {
            return redirect()->to('/admin/users')->with('error', 'Pengguna tidak ditemukan.');
        }

        $data = [
            'name'    => trim((string) $this->request->getPost('name')),
            'phone'   => trim((string) $this->request->getPost('phone')),
            'role_id' => (int) $this->request->getPost('role_id'),
        ];
        $newPass = (string) $this->request->getPost('password');
        if ($newPass !== '' && strlen($newPass) >= 6) {
            $data['password'] = password_hash($newPass, PASSWORD_DEFAULT);
        }

        $userModel->update($id, $data);
        return redirect()->to('/admin/users')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        if ($id === $this->currentUserId()) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }
        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if (!$user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }
        $next = $user['status'] === 'active' ? 'inactive' : 'active';
        $userModel->update($id, ['status' => $next]);

        (new ActivityLogService())->log($this->currentUserId(), 'USER_STATUS_CHANGED', "Status akun {$user['email']} diubah menjadi {$next}");

        return redirect()->back()->with('success', "Status akun {$user['name']} diubah menjadi {$next}.");
    }

    public function delete(int $id)
    {
        if ($id === $this->currentUserId()) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun yang sedang login.');
        }
        (new UserModel())->delete($id);
        return redirect()->to('/admin/users')->with('success', 'Akun pengguna dihapus (soft delete).');
    }

    public function assignOfficer()
    {
        $eventId   = (int) $this->request->getPost('event_id');
        $officerId = (int) $this->request->getPost('officer_id');

        $model = new EventOfficerModel();
        if (!$model->isAssigned($eventId, $officerId)) {
            $model->insert([
                'event_id'    => $eventId,
                'officer_id'  => $officerId,
                'assigned_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to('/admin/users')->with('success', 'Petugas berhasil ditugaskan ke acara.');
    }

    public function removeOfficer(int $id)
    {
        (new EventOfficerModel())->delete($id);
        return redirect()->to('/admin/users')->with('success', 'Penugasan petugas dihapus.');
    }
}
