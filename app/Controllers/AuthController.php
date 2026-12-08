<?php

namespace App\Controllers;

use App\Models\PasswordResetModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('user_id')) {
            return $this->redirectByRole($this->currentRole());
        }

        return view('auth/login', ['title' => 'Masuk — TIKETIN']);
    }

    public function processLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $user = (new UserModel())->findWithRoleByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau password tidak sesuai.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan oleh administrator.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id'   => (int) $user['id'],
            'user_name' => $user['name'],
            'user_email'=> $user['email'],
            'role_id'   => (int) $user['role_id'],
            'role_name' => $user['role_name'],
            'role_slug' => $user['role_slug'],
        ]);

        (new ActivityLogService())->log((int) $user['id'], 'AUTH_LOGIN', 'Pengguna berhasil login ke sistem.');

        return $this->redirectByRole($user['role_slug'])->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function register()
    {
        if (session()->get('user_id')) {
            return $this->redirectByRole($this->currentRole());
        }

        return view('auth/register', ['title' => 'Daftar Akun — TIKETIN']);
    }

    public function processRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'phone'            => 'required|min_length[9]|max_length[25]',
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customerRole = (new RoleModel())->where('slug', 'customer')->first();
        if (!$customerRole) {
            return redirect()->back()->with('error', 'Role Customer belum tersedia di database.');
        }

        $userModel = new UserModel();
        $userId    = $userModel->insert([
            'role_id'  => $customerRole['id'],
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        (new ActivityLogService())->log((int) $userId, 'AUTH_REGISTER', 'Registrasi akun customer baru.');

        return redirect()->to('/login')->with('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
    }

    public function logout()
    {
        $userId = session()->get('user_id');
        if ($userId) {
            (new ActivityLogService())->log((int) $userId, 'AUTH_LOGOUT', 'Pengguna logout dari sistem.');
        }
        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah berhasil logout.');
    }

    // FR-004: Lupa & Reset Password
    public function forgotPassword()
    {
        return view('auth/forgot', ['title' => 'Lupa Password — TIKETIN']);
    }

    public function sendResetToken()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = (new UserModel())->where('email', $email)->first();

        if (!$user) {
            return redirect()->back()->withInput()->with('error', 'Email tidak ditemukan pada sistem.');
        }

        $token = bin2hex(random_bytes(24));
        (new PasswordResetModel())->insert([
            'email'      => $email,
            'token'      => $token,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        (new ActivityLogService())->log((int) $user['id'], 'AUTH_RESET_REQUEST', 'Meminta tautan reset password.');

        // Pada mode lokal/PBKK tampilkan langsung link reset sebagai simulasi email
        return redirect()->back()->with('reset_link', site_url('reset-password/' . $token))
            ->with('success', 'Tautan reset password telah dibuat (berlaku 30 menit).');
    }

    public function resetPasswordForm(string $token)
    {
        $reset = (new PasswordResetModel())
            ->where('token', $token)
            ->where('used_at', null)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (!$reset) {
            return redirect()->to('/forgot-password')->with('error', 'Token reset password tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', [
            'title' => 'Atur Ulang Password — TIKETIN',
            'token' => $token,
            'email' => $reset['email'],
        ]);
    }

    public function processResetPassword()
    {
        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $token      = (string) $this->request->getPost('token');
        $resetModel = new PasswordResetModel();
        $reset      = $resetModel
            ->where('token', $token)
            ->where('used_at', null)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (!$reset) {
            return redirect()->to('/forgot-password')->with('error', 'Token reset tidak valid atau kedaluwarsa.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $reset['email'])->first();
        if (!$user) {
            return redirect()->to('/login')->with('error', 'Pengguna tidak ditemukan.');
        }

        $userModel->update($user['id'], [
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        $resetModel->update($reset['id'], ['used_at' => date('Y-m-d H:i:s')]);

        (new ActivityLogService())->log((int) $user['id'], 'AUTH_PASSWORD_RESET', 'Password berhasil diatur ulang.');

        return redirect()->to('/login')->with('success', 'Password berhasil diperbarui! Silakan login.');
    }
}
