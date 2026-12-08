<?php

namespace App\Services;

use App\Models\ActivityLogModel;

class ActivityLogService
{
    public function log(?int $userId, string $activity, string $description = '', ?string $ip = null): void
    {
        $request = service('request');
        $ipAddr  = $ip ?? ($request ? $request->getIPAddress() : '127.0.0.1');

        (new ActivityLogModel())->insert([
            'user_id'     => $userId,
            'activity'    => $activity,
            'description' => $description,
            'ip_address'  => $ipAddr,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
