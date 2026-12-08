<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session  = session();
        $roleSlug = $session->get('role_slug');

        if (!$session->get('user_id') || !$roleSlug) {
            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $allowed = is_array($arguments) ? $arguments : [];
        if ($allowed !== [] && !in_array($roleSlug, $allowed, true)) {
            return redirect()->to('/')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
