<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\AppSettingModel;
use App\Services\ActivityLogService;

class SettingController extends BaseController
{
    public function index()
    {
        $settings = (new AppSettingModel())->getAllMap();
        $logs     = (new ActivityLogModel())
            ->select('activity_logs.*, users.name as user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit(25)
            ->findAll();

        return view('admin/settings/index', [
            'title'    => 'Pengaturan & Audit Log — TIKETIN',
            'settings' => $settings,
            'logs'     => $logs,
        ]);
    }

    public function update()
    {
        $model = new AppSettingModel();
        $keys  = ['app_name', 'admin_fee', 'booking_expiry_minutes', 'bank_account_info', 'contact_email'];
        foreach ($keys as $key) {
            $val = trim((string) $this->request->getPost($key));
            if ($val !== '') {
                $model->setValue($key, $val);
            }
        }

        (new ActivityLogService())->log($this->currentUserId(), 'SETTINGS_UPDATED', 'Memperbarui konfigurasi aplikasi TIKETIN.');

        return redirect()->to('/admin/settings')->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
