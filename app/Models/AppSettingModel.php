<?php

namespace App\Models;

use CodeIgniter\Model;

class AppSettingModel extends Model
{
    protected $table         = 'app_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_at'];

    public function getValue(string $key, $default = null)
    {
        $row = $this->where('setting_key', $key)->first();
        return $row ? $row['setting_value'] : $default;
    }

    public function setValue(string $key, string $value): void
    {
        $now = date('Y-m-d H:i:s');
        $row = $this->where('setting_key', $key)->first();
        if ($row) {
            $this->update($row['id'], ['setting_value' => $value, 'updated_at' => $now]);
        } else {
            $this->insert(['setting_key' => $key, 'setting_value' => $value, 'updated_at' => $now]);
        }
    }

    public function getAllMap(): array
    {
        $map = [];
        foreach ($this->findAll() as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }
}
