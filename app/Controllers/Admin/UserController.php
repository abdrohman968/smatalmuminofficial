<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;
use App\Services\AuditService;

final class UserController
{
    private const ROLES = ['admin', 'teacher', 'student'];

    public function __construct(
        private UserRepository $users,
        private AuditService $audit
    ) {}

    public function index(Request $request): void
    {
        Auth::requireRole('admin');

        $page = max(1, (int)$request->input('page', 1));
        $search = $request->input('search');
        $role = $request->input('role');
        $role = in_array($role, self::ROLES, true) ? (string)$role : null;
        $isActive = $request->input('status') !== null && $request->input('status') !== ''
            ? (int)$request->input('status')
            : null;

        $pagination = $this->users->paginate(
            $page,
            15,
            $search ? (string)$search : null,
            $role,
            $isActive
        );

        Response::view('admin/users/index', [
            'title' => 'Pengguna',
            'pagination' => $pagination,
            'search' => (string)($search ?? ''),
            'roleFilter' => $role,
            'statusFilter' => $isActive,
            'currentUserId' => (int)(Auth::id() ?? 0),
            'csrf' => Csrf::token(),
        ]);
    }

    public function store(Request $request): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $email = trim((string)($request->input('email') ?? ''));
        // Menu Pengguna hanya membuat akun admin. Akun guru/siswa dibuat dari menu
        // Data Guru dan Data Siswa agar baris profilnya (teachers/students) ikut terbentuk.
        if ((string)$request->input('role', 'admin') !== 'admin') {
            throw new HttpException(422, 'Akun guru dan siswa dibuat melalui menu Data Guru atau menu Data Siswa.');
        }

        $rules = [
            'username' => 'required|string|min:3|max:80',
            'full_name' => 'required|string|max:160',
            'role' => 'required|in:admin',
            'password' => 'required|string|min:6',
        ];
        if ($email !== '') {
            $rules['email'] = 'email|max:190';
        }
        $validated = $request->validate($rules);

        $username = trim((string)$validated['username']);

        if ($this->users->findByUsername($username)) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan.");
        }
        if ($email !== '' && $this->users->findByEmail($email)) {
            throw new HttpException(422, "Email '{$email}' sudah digunakan.");
        }

        $id = $this->users->create([
            'username' => $username,
            'email' => $email !== '' ? $email : null,
            'password' => (string)$validated['password'],
            'full_name' => trim((string)$validated['full_name']),
            'role' => (string)$validated['role'],
            'is_active' => (int)$request->input('is_active', 1),
        ]);

        $this->audit->log('create_user', 'users', $id, ['username' => $username, 'role' => (string)$validated['role']]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'id' => $id, 'message' => 'Pengguna ditambahkan.']);
        }
        Response::redirect('/admin/users?success=Pengguna+ditambahkan');
    }

    public function update(Request $request, string $id): never
    {
        $current = Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $userId = (int)$id;
        $user = $this->users->find($userId);
        if (!$user) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        $email = trim((string)($request->input('email') ?? ''));
        $rules = [
            'username' => 'required|string|min:3|max:80',
            'full_name' => 'required|string|max:160',
            'role' => 'required|in:admin,teacher,student',
        ];
        if ($email !== '') {
            $rules['email'] = 'email|max:190';
        }
        $validated = $request->validate($rules);

        $username = trim((string)$validated['username']);
        $role = (string)$validated['role'];
        $isActive = (int)$request->input('is_active', 1);

        // Cegah admin mengunci dirinya sendiri.
        if ($userId === (int)$current['id']) {
            if ($role !== (string)$user['role']) {
                throw new HttpException(422, 'Anda tidak dapat mengubah role akun Anda sendiri.');
            }
            if ($isActive !== 1) {
                throw new HttpException(422, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
        }

        // Role tidak diubah dari menu Pengguna: akun guru/siswa dikelola di menunya masing-masing,
        // sehingga tidak ada akun dengan role tanpa baris profil.
        if ($role !== (string)$user['role']) {
            throw new HttpException(422, 'Role akun tidak dapat diubah dari menu Pengguna.');
        }

        // Role harus konsisten dengan profil siswa/guru yang tertaut.
        if ((int)$user['has_student'] === 1 && $role !== 'student') {
            throw new HttpException(422, 'Pengguna ini tertaut dengan data siswa; role tidak dapat diubah.');
        }
        if ((int)$user['has_teacher'] === 1 && $role !== 'teacher') {
            throw new HttpException(422, 'Pengguna ini tertaut dengan data guru; role tidak dapat diubah.');
        }

        if ($this->users->findByUsername($username, $userId)) {
            throw new HttpException(422, "Username '{$username}' sudah digunakan oleh pengguna lain.");
        }
        if ($email !== '' && $this->users->findByEmail($email, $userId)) {
            throw new HttpException(422, "Email '{$email}' sudah digunakan oleh pengguna lain.");
        }

        $this->users->update($userId, [
            'username' => $username,
            'email' => $email !== '' ? $email : null,
            'full_name' => trim((string)$validated['full_name']),
            'role' => $role,
            'is_active' => $isActive,
        ]);

        $this->audit->log('update_user', 'users', $userId, ['username' => $username, 'role' => $role]);

        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => true, 'message' => 'Pengguna diperbarui.']);
        }
        Response::redirect('/admin/users?success=Pengguna+diperbarui');
    }

    public function resetPassword(Request $request, string $id): never
    {
        Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $userId = (int)$id;
        if (!$this->users->find($userId)) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $this->users->resetPassword($userId, (string)$validated['password']);
        $this->audit->log('reset_password_user', 'users', $userId);

        Response::redirect('/admin/users?success=Password+pengguna+direset');
    }

    public function toggleStatus(Request $request, string $id): never
    {
        $current = Auth::requireRole('admin');
        Csrf::verify($request->csrfToken());

        $userId = (int)$id;
        if ($userId === (int)$current['id']) {
            throw new HttpException(422, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if (!$this->users->find($userId)) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        $this->users->toggleStatus($userId);
        $this->audit->log('toggle_status_user', 'users', $userId);

        Response::redirect('/admin/users?success=Status+pengguna+diubah');
    }
}