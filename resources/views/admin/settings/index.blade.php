@extends('layouts.admin')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">

        <div class="py-6">
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">
                Pengaturan Sistem
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Atur denda, periode pembayaran, data surat, penomoran, dan integrasi API.
            </p>
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <strong class="font-semibold">Perhatian:</strong>
                Perubahan di halaman ini dapat mempengaruhi perhitungan denda, sinkron pembayaran, dan nomor surat.
                Ubah hanya jika data sudah dipastikan benar.
            </div>

            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    Periksa kembali input yang belum valid.
                </div>
            @endif

            <form id="settingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                @php
                    $inputClass = 'form-input w-full h-11 px-4 text-sm rounded-lg border border-slate-300 bg-white hover:border-slate-400 focus:border-emerald-500 focus:ring-emerald-500';
                    $nomorMulaiValue = $settings['surat_nomor_mulai'] ?? '0001';
                    $contohNomorAwal = str_pad('1', $nomorPadding ?? strlen($nomorMulaiValue), '0', STR_PAD_LEFT);
                @endphp

                <section class="overflow-hidden rounded-2xl border border-emerald-100 bg-emerald-50/70 shadow-sm">
                    <div class="border-b border-emerald-100 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Bagian 1</p>
                        <h2 class="mt-1 text-base font-semibold text-slate-900">Pengaturan Umum</h2>
                        <p class="mt-1 text-sm text-slate-600">Dipakai untuk hitung denda dan matching invoice EdLink.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 bg-white/90 p-5 md:grid-cols-2">
                        <div>
                            <label for="denda_per_hari" class="mb-1 block text-sm font-medium text-slate-700">
                                Nominal Denda Telat Per Hari (Rp)
                            </label>
                            <input type="number" name="denda_per_hari" id="denda_per_hari" value="{{ old('denda_per_hari', $settings['denda_per_hari'] ?? 1000) }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Tarif dasar untuk menghitung keterlambatan dari Loan API.</p>
                        </div>

                        <div>
                            <label for="kode_periode" class="mb-1 block text-sm font-medium text-slate-700">
                                Kode Periode Akademik EdLink
                            </label>
                            <input type="text" name="kode_periode" id="kode_periode" value="{{ old('kode_periode', $settings['kode_periode'] ?? '20251') }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Harus sama dengan <code>id_periode</code> invoice Sevima agar sinkron online cocok.</p>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-sky-100 bg-sky-50/70 shadow-sm">
                    <div class="border-b border-sky-100 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Bagian 2</p>
                        <h2 class="mt-1 text-base font-semibold text-slate-900">Identitas Surat Bebas Pustaka</h2>
                        <p class="mt-1 text-sm text-slate-600">Informasi ini muncul pada nomor surat dan file PDF.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 bg-white/90 p-5 md:grid-cols-2">
                        <div>
                            <label for="surat_kode_satker" class="mb-1 block text-sm font-medium text-slate-700">Kode Satker</label>
                            <input type="text" name="surat_kode_satker" id="surat_kode_satker" value="{{ old('surat_kode_satker', $settings['surat_kode_satker'] ?? 'Un.08') }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Contoh: <code>Un.08</code>.</p>
                        </div>

                        <div>
                            <label for="surat_kode_unit" class="mb-1 block text-sm font-medium text-slate-700">Kode Unit</label>
                            <input type="text" name="surat_kode_unit" id="surat_kode_unit" value="{{ old('surat_kode_unit', $settings['surat_kode_unit'] ?? 'Pust') }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Contoh: <code>Pust</code>.</p>
                        </div>

                        <div>
                            <label for="surat_tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun Nomor Surat</label>
                            <input type="number" name="surat_tahun" id="surat_tahun" min="2000" max="2100" value="{{ old('surat_tahun', $settings['surat_tahun'] ?? now()->format('Y')) }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Bagian tahun pada format nomor, contoh: <code>B-0021/Un.08/Pust/07/2026</code>.</p>
                            @error('surat_tahun')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="kepala_perpustakaan_nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Kepala Perpustakaan</label>
                            <input type="text" name="kepala_perpustakaan_nama" id="kepala_perpustakaan_nama" value="{{ old('kepala_perpustakaan_nama', $settings['kepala_perpustakaan_nama'] ?? '') }}" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Nama ini ditampilkan di area tanda tangan PDF.</p>
                        </div>

                        <div class="md:col-span-2">
                            <label for="kepala_perpustakaan_ttd" class="mb-1 block text-sm font-medium text-slate-700">
                                Tanda Tangan Kepala Perpustakaan (PNG)
                            </label>

                            <div class="grid grid-cols-1 gap-4 rounded-xl border border-sky-100 bg-sky-50/60 p-4 md:grid-cols-2">
                                <div>
                                    <input type="file" name="kepala_perpustakaan_ttd" id="kepala_perpustakaan_ttd" accept="image/png" class="block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-sky-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-sky-700 hover:file:bg-sky-200" onchange="previewTtd(event)">
                                    <p class="mt-2 text-xs text-slate-500">Format wajib PNG, maksimal 1 MB. File disimpan di database.</p>
                                    @error('kepala_perpustakaan_ttd')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="rounded-lg border border-slate-200 bg-white p-4">
                                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Preview TTD Saat Ini</p>
                                    <div id="ttdEmptyState" class="{{ $ttdDataUri ? 'hidden' : '' }} rounded-md border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                                        Belum ada TTD
                                    </div>
                                    <img id="ttdPreview" src="{{ $ttdDataUri ?? '' }}" alt="Preview tanda tangan kepala perpustakaan" class="{{ $ttdDataUri ? '' : 'hidden' }} max-h-28 w-auto rounded-md border border-slate-200 bg-white p-2">
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-violet-100 bg-violet-50/70 shadow-sm">
                    <div class="border-b border-violet-100 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-violet-700">Bagian 3</p>
                        <h2 class="mt-1 text-base font-semibold text-slate-900">Penomoran Surat</h2>
                        <p class="mt-1 text-sm text-slate-600">Bagian ini menjelaskan angka mana yang dipakai sistem saat membuat nomor otomatis.</p>
                    </div>

                    <div class="space-y-5 bg-white/90 p-5">
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="surat_penomoran_mode" class="mb-1 block text-sm font-medium text-slate-700">Mode Penomoran</label>
                                <select name="surat_penomoran_mode" id="surat_penomoran_mode" class="{{ $inputClass }}">
                                    <option value="manual" {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'manual' ? 'selected' : '' }}>Manual</option>
                                    <option value="auto" {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? 'selected' : '' }}>Otomatis</option>
                                </select>
                                <p class="mt-1 text-xs text-slate-500">Manual: admin isi nomor B- sendiri. Otomatis: sistem membuat nomor saat surat dibuat.</p>
                            </div>

                            <div>
                                <label for="surat_nomor_mulai" class="mb-1 block text-sm font-medium text-slate-700">Nomor Mulai dan Format Digit</label>
                                <input type="text" name="surat_nomor_mulai" id="surat_nomor_mulai" value="{{ old('surat_nomor_mulai', $nomorMulaiValue) }}" class="{{ $inputClass }}">
                                <p class="mt-1 text-xs text-slate-500">Contoh <code>0001</code> berarti format 4 digit. Jika nomor berjalan sudah 20, nomor berikutnya tampil <code>0021</code>.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div class="rounded-xl border border-violet-100 bg-violet-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-violet-700">Format Digit</p>
                                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $nomorPadding }} digit</p>
                                <p class="mt-1 text-xs text-slate-500">Contoh awal: <code>{{ $contohNomorAwal }}</code></p>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir Dipakai</p>
                                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $suratNomorTerakhirDipakai ?? '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">Diambil dari data surat yang sudah punya <code>urutan</code>.</p>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Counter Internal</p>
                                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $suratNomorTerakhirFormatted ?? '-' }}</p>
                                <p class="mt-1 text-xs text-slate-500">Setting teknis, bukan patokan utama admin.</p>
                            </div>

                            <div class="rounded-xl border {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50' }} p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? 'text-emerald-700' : 'text-slate-500' }}">
                                    {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? 'Nomor Selanjutnya' : 'Status Otomatis' }}
                                </p>
                                <p class="mt-2 break-words text-sm font-bold {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? 'text-emerald-800' : 'text-slate-500' }}">
                                    {{ ($settings['surat_penomoran_mode'] ?? 'manual') === 'auto' ? ($nextNomorSuratPreview ?? '-') : 'Mode manual' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">Preview tidak menaikkan nomor.</p>
                            </div>
                        </div>

                        @if($suratCounterMismatch)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                <strong class="font-semibold">Catatan counter:</strong>
                                Counter internal berbeda dari nomor terbesar di data surat. Sistem tetap menghitung nomor berikutnya dari angka paling besar agar nomor tidak mundur atau duplikat.
                            </div>
                        @endif

                        <div class="rounded-xl border border-violet-100 bg-violet-50/70 px-4 py-3 text-sm text-slate-700">
                            <strong class="font-semibold text-slate-900">Cara baca singkat:</strong>
                            <span>Nomor Mulai menentukan batas awal dan jumlah digit. Nomor Terakhir Dipakai menunjukkan surat yang benar-benar sudah ada. Saat mode otomatis aktif, sistem akan menampilkan preview angka berikutnya.</span>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bagian teknis</p>
                        <h2 class="mt-1 text-base font-semibold text-slate-900">Konfigurasi Auth Loan API</h2>
                        <p class="mt-1 text-sm text-slate-600">Jarang diubah. Dipakai sistem untuk mengambil token sebelum akses Loan API.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 bg-white p-5 md:grid-cols-2">
                        <div>
                            <label for="loan_api_auth_username" class="mb-1 block text-sm font-medium text-slate-700">Username Auth Loan API</label>
                            <input type="text" name="loan_api_auth_username" id="loan_api_auth_username" value="{{ old('loan_api_auth_username', $settings['loan_api_auth_username'] ?? 'admin-opac') }}" autocomplete="off" class="{{ $inputClass }}">
                            <p class="mt-1 text-xs text-slate-500">Dipakai untuk endpoint <code>/opac/auth</code>.</p>
                            @error('loan_api_auth_username')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="loan_api_auth_password" class="mb-1 block text-sm font-medium text-slate-700">Password Auth Loan API</label>
                            <div class="flex gap-2">
                                <input type="password" name="loan_api_auth_password" id="loan_api_auth_password" value="{{ old('loan_api_auth_password', $loanApiPassword ?? '') }}" autocomplete="new-password" class="{{ $inputClass }}">
                                <button type="button" onclick="togglePasswordVisibility('loan_api_auth_password', this)" class="h-11 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                    Lihat
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Password disimpan terenkripsi di database.</p>
                            @error('loan_api_auth_password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                            @php
                                $maskedLoanApiToken = $loanApiToken
                                    ? substr($loanApiToken, 0, 8) . str_repeat('*', max(strlen($loanApiToken) - 12, 8)) . substr($loanApiToken, -4)
                                    : 'Belum ada token tersimpan';
                            @endphp
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Token Terakhir</p>
                            <p class="mt-1 break-all font-mono text-sm text-slate-700">{{ $maskedLoanApiToken }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                Diperbarui: {{ $loanApiTokenUpdatedAt ? \Carbon\Carbon::parse($loanApiTokenUpdatedAt)->timezone('Asia/Jakarta')->format('d M Y, H:i:s') : '-' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">Sistem mengambil token baru setiap kali melakukan request GET/POST ke Loan API.</p>
                        </div>
                    </div>
                </section>

                <div class="sticky bottom-4 z-20 rounded-2xl border border-slate-200 bg-white/95 px-5 py-4 shadow-lg backdrop-blur">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-500">Pastikan perubahan sudah benar sebelum disimpan.</p>
                        <button type="button" onclick="openConfirmModal()" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-emerald-700">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="confirmModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/50"></div>

    <div class="relative flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-lg">
            <h3 class="text-lg font-semibold text-slate-800">Konfirmasi Perubahan</h3>

            <p class="mt-2 text-sm text-slate-600">
                Perubahan ini bersifat sensitif dan berdampak langsung pada sistem. Apakah Anda yakin ingin menyimpan perubahan ini?
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeConfirmModal()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">
                    Batal
                </button>

                <button type="button" onclick="submitSettingsForm()" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">
                    Ya, Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openConfirmModal() {
        document.getElementById('confirmModal').classList.remove('hidden');
    }

    function closeConfirmModal() {
        document.getElementById('confirmModal').classList.add('hidden');
    }

    function submitSettingsForm() {
        closeConfirmModal();
        document.getElementById('settingsForm').submit();
    }

    function previewTtd(event) {
        const file = event.target.files && event.target.files[0];
        const preview = document.getElementById('ttdPreview');
        const emptyState = document.getElementById('ttdEmptyState');

        if (!file || !preview || !emptyState) {
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            emptyState.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    }

    function togglePasswordVisibility(inputId, button) {
        const input = document.getElementById(inputId);
        if (!input) {
            return;
        }

        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        button.textContent = visible ? 'Lihat' : 'Sembunyi';
    }
</script>
@endsection
