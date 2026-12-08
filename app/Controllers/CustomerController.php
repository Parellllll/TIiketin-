<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;
use App\Services\BookingService;

class CustomerController extends BaseController
{
    public function index()
    {
        (new BookingService())->releaseExpiredBookings();

        $userId   = $this->currentUserId();
        $bookings = (new BookingModel())->getByUser($userId);
        $tickets  = (new ETicketModel())->getFullByUser($userId);

        $paidCount    = count(array_filter($bookings, static fn ($b) => $b['status'] === 'Paid'));
        $pendingCount = count(array_filter($bookings, static fn ($b) => $b['status'] === 'Pending'));

        return view('customer/dashboard', [
            'title'        => 'Dashboard Customer — TIKETIN',
            'bookings'     => $bookings,
            'tickets'      => $tickets,
            'paidCount'    => $paidCount,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function profile()
    {
        $userId = $this->currentUserId();
        $user   = (new UserModel())->findWithRole($userId);
        $logs   = (new ActivityLogModel())
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->limit(15)
            ->findAll();

        return view('customer/profile', [
            'title' => 'Profil & Riwayat Aktivitas — TIKETIN',
            'user'  => $user,
            'logs'  => $logs,
        ]);
    }

    public function updateProfile()
    {
        $userId = $this->currentUserId();
        $rules  = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'required|min_length[8]|max_length[30]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name  = trim((string) $this->request->getPost('name'));
        $phone = trim((string) $this->request->getPost('phone'));

        (new UserModel())->update($userId, ['name' => $name, 'phone' => $phone]);
        session()->set('user_name', $name);

        (new ActivityLogService())->log($userId, 'PROFILE_UPDATED', 'Memperbarui data profil akun.');

        return redirect()->to('/customer/profile')->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function changePassword()
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[6]',
            'confirm_password' => 'required|matches[new_password]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userId    = $this->currentUserId();
        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (!password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini tidak sesuai.');
        }

        $userModel->update($userId, [
            'password' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
        ]);

        (new ActivityLogService())->log($userId, 'PASSWORD_CHANGED', 'Mengubah password akun.');

        return redirect()->to('/customer/profile')->with('success', 'Password berhasil diubah.');
    }
}
