<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['role_id', 'name', 'email', 'password', 'phone', 'status'];

    public function findWithRoleByEmail(string $email): ?array
    {
        return $this->select('users.*, roles.role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.email', $email)
            ->first();
    }

    public function findWithRole(int $id): ?array
    {
        return $this->select('users.*, roles.role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $id)
            ->first();
    }

    public function getAllWithRoles(?string $roleSlug = null, ?string $keyword = null): array
    {
        $builder = $this->select('users.*, roles.role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->orderBy('users.id', 'DESC');

        if ($roleSlug) {
            $builder->where('roles.slug', $roleSlug);
        }
        if ($keyword) {
            $builder->groupStart()
                ->like('users.name', $keyword)
                ->orLike('users.email', $keyword)
                ->orLike('users.phone', $keyword)
                ->groupEnd();
        }

        return $builder->findAll();
    }
}
