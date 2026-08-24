@extends('layouts.admin')

@section('header', 'Profil Mahasiswa Sevima')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white px-6 py-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Hasil pencarian</p>
        <h2 class="mt-1 text-xl font-semibold text-slate-900">NIM {{ $nim }}</h2>
        <p class="mt-2 text-sm text-slate-600">Data berikut dibaca langsung dari respons profil mahasiswa Sevima.</p>
    </div>

    @if(! $result['ok'])
        <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-5 text-red-800 shadow-sm">
            <p class="font-semibold">Data tidak dapat ditampilkan</p>
            <p class="mt-1 text-sm">{{ $result['message'] }}</p>
            @if($result['http_status'])
                <p class="mt-2 text-xs font-medium">HTTP {{ $result['http_status'] }}</p>
            @endif
        </div>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                <h3 class="font-semibold text-slate-900">Seluruh field response</h3>
                <p class="mt-1 text-xs text-slate-500">Object dan array bertingkat ditampilkan menggunakan path lengkap.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-white text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Path</th>
                            <th class="px-6 py-3 font-semibold">Tipe</th>
                            <th class="px-6 py-3 font-semibold">Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($fields as $field)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-6 py-3 font-mono text-xs font-medium text-emerald-700">{{ $field['path'] }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-500">{{ $field['type'] }}</td>
                                <td class="max-w-2xl break-words px-6 py-3 text-slate-800">{{ $field['value'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-slate-500">Response tidak memiliki field yang dapat ditampilkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <details class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <summary class="cursor-pointer bg-slate-50 px-6 py-4 text-sm font-semibold text-slate-900">Raw JSON response</summary>
            <div class="border-t border-slate-200 bg-slate-950 p-5">
                <pre class="max-h-[36rem] overflow-auto whitespace-pre-wrap break-words text-xs leading-6 text-emerald-200">{{ $rawJson }}</pre>
            </div>
        </details>
    @endif
</div>
@endsection
