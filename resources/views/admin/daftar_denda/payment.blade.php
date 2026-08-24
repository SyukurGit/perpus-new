@extends('layouts.admin')

@section('header', 'Detail Pembayaran Denda')

@section('content')

{{-- 
    MODIFIKASI:
    - Tampilan diseragamkan dengan gaya "Struk Final Pembayaran Denda"
    - Layout 3 kolom: kiri (peminjam + total), kanan (daftar item)
    - Hanya styling (Tailwind), logic Alpine tetap sama
--}}
<div x-data="paymentComponent( {{ json_encode($checkoutItems) }} )" class="min-h-screen bg-slate-50 p-6">
    <form action="{{ route('admin.checkout.review') }}" method="POST">
        @csrf

        <input type="hidden" name="peminjam_member_id" value="{{ $peminjam['member_id'] }}">
        <input type="hidden" name="peminjam_member_name" value="{{ $peminjam['member_name'] }}">

        <div class="max-w-6xl mx-auto">
            {{-- Header --}}
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-slate-900">
                    Konfirmasi Pembayaran Denda
                </h1>
                <p class="text-slate-500 mt-1">
                    Kelola nominal denda per item dan pastikan total pembayaran sudah sesuai sebelum melanjutkan.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Kolom Kiri: Informasi Peminjam + Ringkasan Total --}}
                <div class="md:col-span-1 space-y-6">
                    {{-- Card Peminjam --}}
                    <div class="bg-white rounded-lg border border-slate-200 p-5 shadow-sm">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4">Peminjam</h3>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-500">Nama Peminjam</label>
                                <p class="mt-1 text-base font-medium text-slate-900">
                                    {{ $peminjam['member_name'] }}
                                </p>
                            </div>
                            <div class="pt-3 border-t border-slate-200">
                                <label class="block text-sm font-medium text-slate-500">Member ID (NIM)</label>
                                <p class="mt-1 inline-flex rounded-md bg-slate-50 px-2.5 py-1 text-base font-mono text-slate-900 border border-slate-200">
                                    {{ $peminjam['member_id'] }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Card Ringkasan Total --}}
                    <div class="bg-white rounded-lg border border-slate-200 p-5 shadow-sm md:sticky md:top-6">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4">Total Pembayaran</h3>

                        <div class="space-y-4">
                            <div>
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-1">
                                    Jumlah Denda Awal
                                </p>
                                {{-- Total awal dari Alpine (dicoret) --}}
                                <p class="text-base text-slate-500 line-through"
                                   x-text="`Rp ${totalDendaAsli().toLocaleString('id-ID')}`"></p>
                            </div>

                            <div class="border-t border-slate-200 pt-4">
                                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-1">
                                    Jumlah Denda Final
                                </p>
                                {{-- Total akhir dari Alpine --}}
                                <p class="text-4xl font-bold text-rose-600"
                                   x-text="`Rp ${totalDendaFinal().toLocaleString('id-ID')}`"></p>
                            </div>
                        </div>

                        {{-- Tombol Aksi --}}
                        <div class="mt-6 space-y-2">
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 px-4 rounded-lg shadow-sm transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-emerald-500">
                                <i class="fas fa-arrow-right mr-2 text-sm"></i>
                                <span>Lanjut ke Pembayaran</span>
                            </button>

                            <a href="{{ route('admin.daftar_denda.index') }}"
                               class="w-full block text-center mt-2 text-sm text-slate-600 hover:text-red-800">
                                &larr; Batalkan dan Kembali ke Daftar Denda
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Daftar Item Denda --}}
                <div class="md:col-span-2 space-y-4">
                    <div class="bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden">
                        <div class="p-5 border-b border-slate-200">
                            <h3 class="text-lg font-semibold text-slate-800">
                                Item Denda yang Diproses
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Sesuaikan nominal denda jika diperlukan. Perubahan akan langsung mempengaruhi total denda final.
                            </p>
                        </div>

                        <div class="p-5 space-y-4 max-h-[650px] overflow-y-auto">
                            <template x-for="(item, index) in items" :key="item.loan_id">
                                <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                                    <div class="space-y-3">
                                        {{-- Info Buku --}}
                                        <div>
                                            <p class="font-semibold text-slate-900" x-text="item.title"></p>
                                            <p class="text-xs font-mono text-slate-500" x-text="item.item_code"></p>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                                            {{-- Harga Denda Asli --}}
                                            <div class="md:col-span-1">
                                                <label class="block text-sm font-medium text-slate-500 mb-2">
                                                    Denda Awal
                                                </label>
                                                <p class="text-sm text-slate-500 line-through"
                                                   x-text="`Rp ${item.denda_asli.toLocaleString('id-ID')}`"></p>
                                            </div>

                                            {{-- Edit Harga Denda (Final) --}}
                                            <div class="md:col-span-2">
                                                <label :for="'denda-' + item.loan_id"
                                                       class="block text-sm font-medium text-slate-500 mb-2">
                                                   Edit Denda (Diskon)
                                                </label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 font-medium text-sm">
                                                        Rp
                                                    </span>
                                                    <input type="number"
                                                           :id="'denda-' + item.loan_id"
                                                           class="w-full pl-9 pr-3 py-2 rounded-md border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                                           x-model.number="item.denda_final"
                                                           placeholder="0"
                                                           min="0">
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Keterangan per item --}}
                                        <div>
                                            <label :for="'keterangan-' + item.loan_id"
                                                   class="block text-sm font-medium text-slate-500 mb-2">
                                                Keterangan
                                            </label>
                                            <textarea :id="'keterangan-' + item.loan_id"
                                                      class="w-full px-3 py-2 rounded-md border border-slate-300 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all resize-none"
                                                      x-model="item.keterangan"
                                                      placeholder="Opsional — catatan untuk item ini"
                                                      rows="2"
                                                      maxlength="500"></textarea>
                                        </div>

                                        {{-- Input Hidden untuk Controller --}}
                                        <input type="hidden"
                                               :name="`items[${item.loan_id}][denda_final]`"
                                               :value="item.denda_final">
                                        <input type="hidden"
                                               :name="`items[${item.loan_id}][judul]`"
                                               :value="item.title">
                                        <input type="hidden"
                                               :name="`items[${item.loan_id}][item_code]`"
                                               :value="item.item_code">
                                        <input type="hidden"
                                               :name="`items[${item.loan_id}][keterlambatan]`"
                                               :value="item.keterlambatan">
                                        <input type="hidden"
                                               :name="`items[${item.loan_id}][keterangan]`"
                                               :value="item.keterangan">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    function paymentComponent(initialItems) {
        return {
            items: initialItems.map(item => ({
                ...item,
                denda_asli: parseFloat(item.denda) || 0,
                denda_final: parseFloat(item.denda) || 0,
                keterangan: item.keterangan || ''
            })),

            totalDendaAsli() {
                return this.items.reduce((sum, item) => {
                    return sum + (parseFloat(item.denda_asli) || 0);
                }, 0);
            },

            totalDendaFinal() {
                return this.items.reduce((sum, item) => {
                    const dendaValue = parseFloat(item.denda_final) || 0;
                    return sum + dendaValue;
                }, 0);
            }
        }
    }
</script>

@endsection
