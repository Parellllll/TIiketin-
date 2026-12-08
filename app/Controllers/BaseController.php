<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var list<string> */
    protected $helpers = ['tiketin', 'form', 'url'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function currentUserId(): int
    {
        return (int) session()->get('user_id');
    }

    protected function currentRole(): string
    {
        return (string) session()->get('role_slug');
    }

    protected function redirectByRole(string $roleSlug)
    {
        return match ($roleSlug) {
            'admin'     => redirect()->to('/admin/dashboard'),
            'organizer' => redirect()->to('/organizer/dashboard'),
            'officer'   => redirect()->to('/officer/checkin'),
            default     => redirect()->to('/customer/dashboard'),
        };
    }
}
