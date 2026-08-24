<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccess;
use App\Models\User;
use App\Services\LogActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index()
    {
        $adminAccesses = AdminAccess::with(['user', 'creator'])
            ->orderByRaw("role = 'superadmin' desc")
            ->orderBy('username')
            ->paginate(20);

        return view('admin.admin.index', [
            'adminAccesses' => $adminAccesses,
            'roles' => AdminAccess::roles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'digits_between:1,30', 'unique:admin_accesses,username'],
            'role' => ['required', Rule::in(AdminAccess::roles())],
        ], [
            'username.unique' => 'Username ini sudah terdaftar sebagai admin.',
            'username.digits_between' => 'Username harus berupa angka.',
        ]);

        $adminAccess = AdminAccess::create([
            'username' => $validated['username'],
            'role' => $validated['role'],
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        LogActivity::record(
            'ADMIN_ACCESS',
            'CREATE',
            "Menambahkan akses {$adminAccess->role} untuk username {$adminAccess->username}",
            $adminAccess->id,
            $adminAccess->only(['username', 'role', 'is_active'])
        );

        return back()->with('success', 'Akses admin berhasil ditambahkan.');
    }

    public function update(Request $request, AdminAccess $adminAccess): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(AdminAccess::roles())],
        ]);

        if (!$this->canChangeRole($adminAccess, $validated['role'])) {
            return back()->with('error', 'Superadmin terakhir tidak boleh diturunkan menjadi admin.');
        }

        $oldRole = $adminAccess->role;
        $adminAccess->update(['role' => $validated['role']]);

        LogActivity::record(
            'ADMIN_ACCESS',
            'UPDATE',
            "Mengubah role username {$adminAccess->username} dari {$oldRole} menjadi {$adminAccess->role}",
            $adminAccess->id,
            ['old_role' => $oldRole, 'new_role' => $adminAccess->role]
        );

        return back()->with('success', 'Role admin berhasil diperbarui.');
    }

    public function toggle(AdminAccess $adminAccess): RedirectResponse
    {
        if ($adminAccess->is_active && !$this->canDisableOrDelete($adminAccess)) {
            return back()->with('error', 'Superadmin terakhir tidak boleh dinonaktifkan atau akses sendiri tidak boleh dimatikan.');
        }

        $adminAccess->update(['is_active' => !$adminAccess->is_active]);

        LogActivity::record(
            'ADMIN_ACCESS',
            $adminAccess->is_active ? 'ACTIVATE' : 'DEACTIVATE',
            ($adminAccess->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " akses {$adminAccess->role} untuk username {$adminAccess->username}",
            $adminAccess->id,
            $adminAccess->only(['username', 'role', 'is_active'])
        );

        return back()->with('success', 'Status akses admin berhasil diperbarui.');
    }

    public function destroy(AdminAccess $adminAccess): RedirectResponse
    {
        if (!$this->canDisableOrDelete($adminAccess)) {
            return back()->with('error', 'Superadmin terakhir tidak boleh dihapus atau akses sendiri tidak boleh dihapus.');
        }

        $data = $adminAccess->only(['username', 'role', 'is_active']);
        $adminAccess->delete();

        LogActivity::record(
            'ADMIN_ACCESS',
            'DELETE',
            "Menghapus akses {$data['role']} untuk username {$data['username']}",
            null,
            $data
        );

        return back()->with('success', 'Akses admin berhasil dihapus.');
    }

    public function showLog(User $user)
    {
        $logs = $user->adminLogs()
            ->latest()
            ->paginate(20);

        return view('admin.admin.log', [
            'user' => $user,
            'logs' => $logs,
        ]);
    }

    private function canChangeRole(AdminAccess $adminAccess, string $newRole): bool
    {
        if ($adminAccess->role !== AdminAccess::ROLE_SUPERADMIN || $newRole === AdminAccess::ROLE_SUPERADMIN) {
            return true;
        }

        return AdminAccess::where('role', AdminAccess::ROLE_SUPERADMIN)
            ->where('is_active', true)
            ->whereKeyNot($adminAccess->id)
            ->exists();
    }

    private function canDisableOrDelete(AdminAccess $adminAccess): bool
    {
        if (Auth::user()?->username === $adminAccess->username) {
            return false;
        }

        if ($adminAccess->role !== AdminAccess::ROLE_SUPERADMIN || !$adminAccess->is_active) {
            return true;
        }

        return AdminAccess::where('role', AdminAccess::ROLE_SUPERADMIN)
            ->where('is_active', true)
            ->whereKeyNot($adminAccess->id)
            ->exists();
    }
}
