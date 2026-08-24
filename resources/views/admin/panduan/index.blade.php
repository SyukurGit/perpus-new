@extends('layouts.admin')

@section('title', 'Panduan Admin')

@section('content')
<div class="w-full px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-8 overflow-hidden rounded-3xl bg-slate-950 shadow-sm">
        <div class="relative px-6 py-8 sm:px-8">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(16,185,129,0.22),transparent_35%),linear-gradient(135deg,rgba(15,23,42,1),rgba(30,41,59,0.94))]"></div>
            <div class="relative">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-300">Perpustakaan UIN Ar-Raniry</p>
                    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-white">Panduan Operasional Admin</h1>
                    <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-300">
                        Panduan singkat untuk petugas perpustakaan dalam mengelola denda, pembayaran EdLink, dan Surat Bebas Pustaka melalui sistem OPAC.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <main class="space-y-6">
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-950">Gambaran Umum Sistem</h2>
                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Sistem ini membantu Perpustakaan UIN Ar-Raniry mengelola pembayaran denda keterlambatan buku dan penerbitan Surat Bebas Pustaka. Admin dapat memproses pembayaran tunai, menyiapkan pembayaran online melalui EdLink, memantau status pembayaran, dan mencetak surat untuk mahasiswa yang sudah bebas dari tanggungan perpustakaan.
                </p>

                <div class="mt-5 grid gap-4 md:grid-cols-3">
                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Denda</p>
                        <p class="mt-2 text-sm leading-6 text-amber-900">Melihat mahasiswa yang memiliki denda atau pinjaman yang perlu diselesaikan.</p>
                    </div>
                    <div class="rounded-2xl border border-blue-100 bg-blue-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">EdLink</p>
                        <p class="mt-2 text-sm leading-6 text-blue-900">Membantu proses pembayaran online dan pengecekan apakah mahasiswa sudah membayar.</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Surat</p>
                        <p class="mt-2 text-sm leading-6 text-emerald-900">Menerbitkan Surat Bebas Pustaka setelah mahasiswa tidak memiliki tanggungan.</p>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-950">Alur Pembayaran Denda</h2>

                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 p-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v-1"/></svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Offline</p>
                                <h3 class="font-semibold text-slate-950">Pembayaran Tunai</h3>
                            </div>
                        </div>
                        <ol class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
                            <li>1. Admin membuka menu <b>Daftar Denda</b>.</li>
                            <li>2. Pilih data mahasiswa dan buku yang akan dibayar.</li>
                            <li>3. Admin memilih metode <b>Offline</b>.</li>
                            <li>4. Sistem langsung mencatat pembayaran sebagai selesai.</li>
                            <li>5. Status pinjaman buku ikut diperbarui agar mahasiswa bisa lanjut proses bebas pustaka.</li>
                        </ol>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-100 text-blue-700">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h7l5 5v11a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Online</p>
                                <h3 class="font-semibold text-slate-950">Pembayaran EdLink</h3>
                            </div>
                        </div>
                        <ol class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
                            <li>1. Admin checkout denda dan memilih metode <b>Online</b>.</li>
                            <li>2. Sistem mencatat pembayaran sebagai <b>Pending</b>.</li>
                            <li>3. Admin mengunduh file Excel invoice dari menu <b>Status EdLink</b>.</li>
                            <li>4. File Excel dikirim manual ke pihak yang memproses tagihan EdLink.</li>
                            <li>5. Mahasiswa membayar lewat aplikasi EdLink.</li>
                            <li>6. Admin atau mahasiswa dapat menekan tombol sinkron untuk mengecek apakah pembayaran sudah lunas.</li>
                            <li>7. Jika sudah lunas, sistem menyelesaikan pembayaran dan memperbarui status pinjaman buku.</li>
                        </ol>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-950">Status EdLink dan Sinkronisasi</h2>
                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Menu <b>Status EdLink</b> digunakan untuk melihat semua pembayaran online yang masih pending maupun yang sudah selesai. Admin dapat mengunduh invoice, melakukan sinkron satu data, atau menjalankan sinkron massal langsung dari browser. Saat sinkron massal berjalan, biarkan tab tetap terbuka sampai proses selesai.
                </p>
                <div class="mt-5 rounded-2xl border border-blue-100 bg-blue-50 p-5 text-sm leading-6 text-blue-900">
                    Jika mahasiswa sudah membayar tetapi status masih pending, cek kembali lewat tombol sinkron. Bila tetap belum berubah, pastikan invoice yang dikirim sesuai dengan NIM, periode, dan nominal pembayaran.
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-950">Surat Bebas Pustaka</h2>
                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Surat Bebas Pustaka hanya boleh diterbitkan untuk mahasiswa yang sudah tidak memiliki tanggungan perpustakaan. Sistem akan membantu admin mengecek status mahasiswa sebelum surat dibuat.
                </p>

                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5">
                        <h3 class="font-semibold text-amber-950">Yang Dicek Sistem</h3>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-amber-900">
                            <li>Data mahasiswa harus ditemukan.</li>
                            <li>Mahasiswa tidak sedang meminjam buku.</li>
                            <li>Mahasiswa tidak memiliki denda yang belum selesai.</li>
                            <li>Jika masih meminjam buku walaupun belum telat, surat tetap tidak bisa dibuat.</li>
                            <li>Jika surat sudah pernah dibuat, sistem akan menampilkan surat yang sudah ada.</li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                        <h3 class="font-semibold text-emerald-950">Cetak Mandiri Mahasiswa</h3>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-emerald-900">
                            <li>Mahasiswa bisa membuat surat sendiri dari halaman publik jika pengaturan penomoran sedang <b>Otomatis</b>.</li>
                            <li>Jika pengaturan penomoran <b>Manual</b>, mahasiswa diminta menghubungi admin.</li>
                            <li>Surat yang dibuat mahasiswa tetap tercatat dan muncul di halaman admin.</li>
                            <li>Jika surat sudah ada, tombol download akan tetap tersedia.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-950">Halaman Monitoring</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h3 class="font-semibold text-slate-950">Riwayat Update Loan</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Dipakai untuk melihat apakah pembaruan status buku ke sistem pinjaman berhasil atau gagal.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h3 class="font-semibold text-slate-950">Laporan Pembayaran</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Dipakai untuk melihat riwayat pembayaran dan detail transaksi mahasiswa.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h3 class="font-semibold text-slate-950">Laporan Bulanan</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Dipakai untuk melihat rekap pendapatan bulanan dan mengunduh laporan Excel.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h3 class="font-semibold text-slate-950">Pengaturan</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Dipakai oleh superadmin untuk mengatur denda per hari, periode, tanda tangan, dan mode nomor surat.</p>
                    </div>
                </div>
            </section>
        </main>

        <aside class="space-y-6">
            <section class="rounded-3xl border border-red-200 bg-white p-5 shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-red-100 text-red-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-950">Backup Database</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Unduh salinan database sebelum perubahan besar atau backup rutin.</p>
                    </div>
                </div>
                <div class="mt-4 rounded-2xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-800">
                    Estimasi ukuran database: <span class="font-semibold">{{ $systemInfo['db_size'] }}</span>
                </div>
                <form method="POST" action="{{ route('admin.panduan.backup') }}" class="mt-4" onsubmit="return confirm('Download backup database MySQL sekarang?');">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-red-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700">
                        Download MySQL (.sql)
                    </button>
                </form>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Ringkasan Sistem</h2>
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Total Surat</dt>
                        <dd class="font-semibold text-slate-900">{{ $systemInfo['total_surat'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Jam Server</dt>
                        <dd class="font-mono text-xs text-slate-900">{{ $systemInfo['server_time'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-500">Admin Login</dt>
                        <dd class="font-semibold text-slate-900">{{ $systemInfo['current_user'] }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Menu Cepat</h2>
                <div class="mt-4 grid gap-2 text-sm">
                    <a href="{{ route('admin.daftar_denda.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 font-semibold text-slate-800 hover:bg-slate-100">Daftar Denda</a>
                    <a href="{{ route('admin.status.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 font-semibold text-slate-800 hover:bg-slate-100">Status EdLink</a>
                    <a href="{{ route('admin.surat.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 font-semibold text-slate-800 hover:bg-slate-100">Surat Bebas Pustaka</a>
                    <a href="{{ route('admin.loan-return-logs.index') }}" class="rounded-xl bg-slate-50 px-4 py-3 font-semibold text-slate-800 hover:bg-slate-100">Riwayat Update Loan</a>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
