@extends('layouts.admin')

@section('content')
<div class="px-4 sm:px-6 lg:px-8" x-data="{ deleteStep: 0, deleteTarget: null, deleteConfirmed: false }">
  
  {{-- FLASH MESSAGES --}}
  @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg relative" role="alert">
      <strong class="font-bold">✅ Berhasil!</strong>
      <span class="block sm:inline">{{ session('success') }}</span>
    </div>
  @endif

  @if(session('error'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative" role="alert">
      <strong class="font-bold">❌ Gagal!</strong>
      <span class="block sm:inline">{{ session('error') }}</span>
    </div>
  @endif

  @if(session('warning'))
    <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-700 px-4 py-3 rounded-lg relative" role="alert">
      <strong class="font-bold">⚠️ Perhatian!</strong>
      <span class="block sm:inline">{{ session('warning') }}</span>
    </div>
  @endif

  @if ($errors->any())
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg" role="alert">
      <strong class="font-bold">Validasi gagal.</strong>
      <span class="block sm:inline">{{ $errors->first() }}</span>
    </div>
  @endif

  @php
    $currentSort = $currentSort ?? request('sort', 'created_at');
    $currentDirection = $currentDirection ?? request('direction', 'desc');
    $sortUrl = function (string $column) use ($currentSort, $currentDirection) {
        $nextDirection = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';
        $query = array_merge(request()->except(['page', 'sort', 'direction']), [
            'sort' => $column,
            'direction' => $nextDirection,
        ]);

        return url()->current() . '?' . http_build_query($query);
    };
    $sortIcon = function (string $column) use ($currentSort, $currentDirection) {
        if ($currentSort !== $column) {
            return '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-300">↕</span>';
        }

        return $currentDirection === 'asc'
            ? '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-800">↑</span>'
            : '<span class="ml-1 inline-flex h-4 w-4 shrink-0 items-center justify-center leading-none text-slate-800">↓</span>';
    };
  @endphp

  <div class="sm:flex sm:items-center">
    <div class="sm:flex-auto">
      <h1 class="text-xl font-semibold text-gray-900">Surat Bebas Pustaka</h1>
      <p class="mt-2 text-sm text-gray-700">Daftar draft dan riwayat surat bebas pustaka. Surat baru bisa di-download setelah nomor B- diisi.</p>
    </div>
    <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
      <a href="{{ route('admin.surat.create') }}" class="inline-flex items-center justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
        + Buat Surat Baru
      </a>
    </div>
  </div>

  {{-- TOOLBAR FILTER & SEARCH --}}
  <div class="mt-8 bg-white p-4 rounded-lg shadow-sm border border-gray-200">
      
      <form action="{{ route('admin.surat.index') }}" method="GET" class="space-y-4">
          <input type="hidden" name="sort" value="{{ $currentSort }}">
          
          {{-- Baris 1: Search & Sort & Per Page --}}
          <div class="flex flex-col sm:flex-row gap-4 items-end">
              
              {{-- 1. Search NIM --}}
              <div class="flex-1">
                  <label for="search" class="block text-xs font-medium text-gray-700 mb-1">Cari NIM</label>
                  <div class="relative">
                      <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                          <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                      </div>
                      <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari NIM..." 
                             class="block w-full pl-10 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
                  </div>
              </div>

               {{-- 2. Sort Dropdown --}}
               <div class="w-full sm:w-52">
                   <label for="direction" class="block text-xs font-medium text-gray-700 mb-1">Arah Urutan</label>
                   <select id="direction" name="direction" onchange="this.form.submit()" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
                       <option value="desc" {{ $currentDirection == 'desc' ? 'selected' : '' }}>Menurun</option>
                       <option value="asc" {{ $currentDirection == 'asc' ? 'selected' : '' }}>Menaik</option>
                   </select>
               </div>

              {{-- 3. Per Page Dropdown --}}
              <div class="w-full sm:w-32">
                  <label for="per_page" class="block text-xs font-medium text-gray-700 mb-1">Tampilkan</label>
                  <select id="per_page" name="per_page" onchange="this.form.submit()" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2 border">
                      <option value="15" {{ $perPage == 15 ? 'selected' : '' }}>15</option>
                      <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                      <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                      <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                  </select>
              </div>

              {{-- 4. Button Submit --}}
              <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                  <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  Cari
              </button>
          </div>

          {{-- Info & Reset --}}
          <div class="flex justify-between items-center pt-2 border-t border-gray-100">
              <p class="text-xs text-gray-500">
                  Menampilkan <span class="font-semibold text-gray-700">{{ $surat->firstItem() ?? 0 }}</span> 
                  sampai <span class="font-semibold text-gray-700">{{ $surat->lastItem() ?? 0 }}</span> 
                  dari <span class="font-semibold text-gray-700">{{ $surat->total() }}</span> data
              </p>
               @if($search || $currentSort !== 'created_at' || $currentDirection !== 'desc' || $perPage != 15)
                  <a href="{{ route('admin.surat.index') }}" class="text-xs text-red-600 hover:text-red-800 font-medium hover:underline">
                      Reset Filter
                  </a>
              @endif
          </div>
          
      </form>
  </div>

  <div class="mt-6 flex flex-col">
    <div class="-my-2 -mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
      <div class="inline-block min-w-full py-2 align-middle md:px-6 lg:px-8">
        <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
          <table class="min-w-full divide-y divide-gray-300">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">
                  <a href="{{ $sortUrl('urutan') }}" class="inline-flex items-center text-slate-700 hover:text-slate-950">
                    <span>Nomor Surat</span>{!! $sortIcon('urutan') !!}
                  </a>
                </th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">
                  <a href="{{ $sortUrl('nim') }}" class="inline-flex items-center text-slate-700 hover:text-slate-950">
                    <span>NIM</span>{!! $sortIcon('nim') !!}
                  </a>
                </th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Nama Mahasiswa</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Prodi</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Admin Pencetak</th>
                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">
                  <a href="{{ $sortUrl('created_at') }}" class="inline-flex items-center text-slate-700 hover:text-slate-950">
                    <span>Tanggal Dibuat</span>{!! $sortIcon('created_at') !!}
                  </a>
                </th>
                <th scope="col" class="py-3.5 pl-3 pr-4 text-right text-sm font-semibold text-gray-900 sm:pr-6">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              @forelse($surat as $item)
              <tr>
                <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6 min-w-[360px]">
                  <div>
                    @if($item->nomor_surat)
                      <div class="font-semibold text-gray-900">{{ $item->nomor_surat }}</div>
                      <div class="mt-1 text-xs text-emerald-700">Siap download</div>
                    @else
                      <div class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">
                        Menunggu nomor B-
                      </div>
                      <form action="{{ route('admin.surat.nomor.update', $item->id) }}" method="POST" class="mt-3 flex max-w-xs items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <span class="text-sm font-semibold text-slate-600">B-</span>
                        <input type="text" name="nomor_b" inputmode="numeric" pattern="[0-9]*" maxlength="10" placeholder="0135" class="block w-24 rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm font-semibold text-slate-900 shadow-sm focus:border-amber-500 focus:ring-amber-500">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-amber-700">
                          Simpan
                        </button>
                      </form>
                    @endif
                  </div>
                </td>
                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->nim }}</td>
                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->nama }}</td>
                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->prodi }}</td>
                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->admin_pencetak }}</td>
                <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->created_at->format('d M Y H:i') }}</td>
                <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                  <div class="flex items-center justify-end gap-2">
                    @if($item->nomor_surat)
                      <a href="{{ route('admin.surat.download', $item->id) }}" target="_blank" rel="noopener" title="Download PDF" aria-label="Download PDF" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 transition hover:bg-blue-100 hover:text-blue-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                      </a>

                      <a href="{{ $item->verificationUrl() }}" target="_blank" rel="noopener" title="Lihat sign/verifikasi" aria-label="Lihat sign/verifikasi" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100 hover:text-emerald-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                      </a>
                    @else
                      <span title="Isi nomor dulu" aria-label="Isi nomor dulu" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                      </span>

                      <span title="Sign/verifikasi belum tersedia" aria-label="Sign/verifikasi belum tersedia" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                      </span>
                    @endif

                    @if($isSuperAdmin ?? false)
                      <button type="button" title="Hapus surat" aria-label="Hapus surat" @click="deleteTarget = @js(['url' => route('admin.surat.destroy', $item), 'nim' => $item->nim, 'nama' => $item->nama, 'nomor' => $item->nomor_surat ?: 'Belum bernomor']); deleteConfirmed = false; deleteStep = 1" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 transition hover:bg-red-100 hover:text-red-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m2 0H7m3 0V5a2 2 0 012-2h0a2 2 0 012 2v2"/></svg>
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                  <td colspan="7" class="py-10 text-center text-gray-500 bg-gray-50">
                      Tidak ada data surat yang ditemukan.
                  </td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  @if($isSuperAdmin ?? false)
    <div x-cloak x-show="deleteStep > 0" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 px-4 py-6" role="dialog" aria-modal="true">
      <div class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl sm:p-6" @click.outside="deleteStep = 0; deleteTarget = null; deleteConfirmed = false">
        <template x-if="deleteStep === 1">
          <div>
            <div class="flex items-start gap-3">
              <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-red-100 text-red-700">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
              </div>
              <div>
                <h2 class="text-lg font-semibold text-slate-950">Konfirmasi hapus surat</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                  Surat untuk NIM <strong x-text="deleteTarget?.nim"></strong> akan dihapus dari daftar. Lanjutkan hanya jika data ini benar-benar salah atau duplikat.
                </p>
              </div>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <button type="button" @click="deleteStep = 0; deleteTarget = null; deleteConfirmed = false" class="inline-flex justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
              <button type="button" @click="deleteStep = 2" class="inline-flex justify-center rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Lanjutkan</button>
            </div>
          </div>
        </template>

        <template x-if="deleteStep === 2">
          <form method="POST" :action="deleteTarget?.url">
            @csrf
            @method('DELETE')
            <h2 class="text-lg font-semibold text-red-700">Peringatan terakhir</h2>
            <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-900">
              <p><strong>Nomor:</strong> <span x-text="deleteTarget?.nomor"></span></p>
              <p><strong>NIM:</strong> <span x-text="deleteTarget?.nim"></span></p>
              <p><strong>Nama:</strong> <span x-text="deleteTarget?.nama"></span></p>
            </div>
            <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-700">
              <input type="checkbox" x-model="deleteConfirmed" class="mt-1 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
              <span>Saya paham penghapusan ini permanen dan hanya dilakukan untuk data surat yang memang harus dihapus.</span>
            </label>
            <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <button type="button" @click="deleteStep = 1; deleteConfirmed = false" class="inline-flex justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</button>
              <button type="submit" :disabled="!deleteConfirmed" class="inline-flex justify-center rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:bg-slate-300">Ya, Hapus Permanen</button>
            </div>
          </form>
        </template>
      </div>
    </div>
  @endif

  {{-- Paginasi (Otomatis muncul jika data > 15) --}}
  <div class="mt-4">
      {{ $surat->links('vendor.pagination.tailwind') }}
  </div>
</div>
@endsection
