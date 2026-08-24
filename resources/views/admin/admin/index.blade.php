@extends('layouts.admin')

@section('header', 'Daftar Admin')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    {{-- Notifikasi --}}
    @if (session('success'))
        <div class="flex items-center gap-3 rounded-r-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 text-emerald-800 shadow-sm">
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="flex items-center gap-3 rounded-r-xl border-l-4 border-red-500 bg-red-50 p-4 text-red-800 shadow-sm">
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="flex items-center gap-3 rounded-r-xl border-l-4 border-red-500 bg-red-50 p-4 text-red-800 shadow-sm">
            <span class="text-sm font-medium">{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Form Tambah Admin (Layout Horizontal) --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="text-xl font-bold text-slate-800">Tambah Akses Admin Baru</h2>
            <p class="mt-1 text-sm text-slate-500">Berikan akses masuk dengan memasukkan username angka dari Keycloak.</p>
        </div>

        <form action="{{ route('admin.pengguna.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 items-end gap-5 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">Username Keycloak</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]+"
                        value="{{ old('username') }}"
                        placeholder="Contoh: 220705058"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm transition focus:border-slate-900 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-900"
                        required
                    >
                </div>

                <div class="md:col-span-5">
                    <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Role Sistem</label>
                    <select
                        id="role"
                        name="role"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm transition focus:border-slate-900 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-900"
                        required
                    >
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', 'admin') === $role)>
                                {{ $role === 'superadmin' ? 'Superadmin' : 'Admin' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-md transition hover:bg-slate-800 hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                        + Tambahkan
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel Daftar Admin --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col items-start justify-between gap-4 border-b border-slate-200 bg-slate-50/50 p-6 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Direktori Administrator</h2>
                <p class="text-sm text-slate-500">Kelola izin masuk dan ubah role pengguna OPAC.</p>
            </div>
            <div class="flex h-8 items-center rounded-full bg-slate-200 px-4 text-xs font-bold text-slate-700">
                Total Data: {{ $adminAccesses->total() }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1024px] table-auto border-collapse">
                <thead class="bg-slate-100 text-xs font-bold tracking-wider text-slate-600 uppercase">
                    <tr>
                        <th class="px-6 py-4 text-left">Username & ID</th>
                        <th class="px-6 py-4 text-left">Profil Pengguna</th>
                        <th class="px-6 py-4 text-left">Pengaturan Role</th>
                        <th class="px-6 py-4 text-left">Status</th>
                        <th class="px-6 py-4 text-left">Riwayat Penambahan</th>
                        <th class="px-6 py-4 text-right">Aksi & Log</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($adminAccesses as $access)
                        @php($user = $access->user)
                        <tr class="transition-colors hover:bg-slate-50/80">
                            <td class="px-6 py-5 align-top">
                                <div class="font-bold text-slate-900">{{ $access->username }}</div>
                                <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                                    #{{ $access->id }}
                                </div>
                            </td>
                            
                            <td class="px-6 py-5 align-top">
                                @if ($user)
                                    <div class="font-semibold text-slate-800">{{ $user->name }}</div>
                                    <div class="text-slate-500">{{ $user->email }}</div>
                                    <div class="mt-1.5 inline-block rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                        KC: {{ $user->keycloak_id }}
                                    </div>
                                @else
                                    <div class="flex items-center gap-2 font-medium text-orange-500">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        Belum login
                                    </div>
                                    <div class="mt-1 text-xs text-slate-400">Menunggu login pertama...</div>
                                @endif
                            </td>

                            <td class="px-6 py-5 align-top">
                                <form action="{{ route('admin.pengguna.update', $access) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected($access->role === $role)>
                                                {{ $role === 'superadmin' ? 'Superadmin' : 'Admin' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 hover:text-slate-900">
                                        Simpan
                                    </button>
                                </form>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ $access->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $access->is_active ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                                    {{ $access->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="font-medium text-slate-700">{{ $access->creator?->name ?? 'Sistem' }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $access->created_at->format('d M Y, H:i') }}</div>
                                @if ($user)
                                    <div class="mt-2 text-[11px] text-slate-400" title="Login Terakhir">
                                        Masuk: {{ $user->updated_at->diffForHumans() }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($user)
                                        <a href="{{ route('admin.pengguna.log', $user) }}" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">
                                            Log
                                        </a>
                                    @else
                                        <button type="button" disabled class="cursor-not-allowed rounded-lg bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                            Log
                                        </button>
                                    @endif

                                    <form action="{{ route('admin.pengguna.toggle', $access) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold {{ $access->is_active ? 'text-amber-600 hover:bg-amber-50 hover:border-amber-200' : 'text-emerald-600 hover:bg-emerald-50 hover:border-emerald-200' }} transition">
                                            {{ $access->is_active ? 'Matikan' : 'Nyalakan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.pengguna.destroy', $access) }}" method="POST" onsubmit="return confirm('Hapus akses admin ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100 hover:border-red-200">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                    <svg class="h-6 w-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-slate-900">Belum Ada Admin Terdaftar</p>
                                <p class="mt-1 text-xs text-slate-500">Mulai dengan menambahkan username melalui form di atas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($adminAccesses->hasPages())
            <div class="border-t border-slate-200 bg-slate-50/50 p-5">
                {{ $adminAccesses->links('vendor.pagination.tailwind') }}
            </div>
        @endif
    </div>
</div>
@endsection