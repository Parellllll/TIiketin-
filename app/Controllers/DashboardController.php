<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\ReportService;

class DashboardController extends BaseController
{
    public function admin()
    {
        (new BookingService())->releaseExpiredBookings();

        $role  = $this->currentRole();
        $stats = (new ReportService())->getDashboardStats($role, $this->currentUserId());

        return view('admin/dashboard', [
            'title'     => ($role === 'organizer' ? 'Dashboard Event Organizer' : 'Dashboard Super Admin') . ' — TIKETIN',
            'stats'     => $stats,
            'dashboardMode' => $role,
        ]);
    }

    public function organizer()
    {
        return $this->admin();
    }

    public function officer()
    {
        return redirect()->to('/officer/checkin');
    }
}
