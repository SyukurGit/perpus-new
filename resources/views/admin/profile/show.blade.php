@extends('layouts.admin')

@section('header', 'Profil Mahasiswa Sevima')

@section('content')
<div class="space-y-6">
    @if(! $result['ok'])
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Hasil pencarian</p>
            <h2 class="mt-1 text-xl font-semibold text-slate-900">NIM {{ $nim }}</h2>
        </div>

        <div class="rounded-2xl border border-red-200 bg-red-50 px-6 py-5 text-red-800 shadow-sm">
            <p class="font-semibold">Data tidak dapat ditampilkan</p>
            <p class="mt-1 text-sm">{{ $result['message'] }}</p>
            @if($result['http_status'])
                <p class="mt-2 text-xs font-medium">HTTP {{ $result['http_status'] }}</p>
            @endif
        </div>
    @else
        <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 text-white shadow-xl shadow-slate-900/10">
            <div class="p-6 sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-3xl border border-white/15 bg-white/10 text-2xl font-semibold tracking-wide shadow-inner backdrop-blur">
                        {{ $presentation['initials'] }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-300">Profil Mahasiswa</p>
                            @if($presentation['status'])
                                <span class="rounded-full border border-emerald-300/30 bg-emerald-400/10 px-2.5 py-1 text-xs font-semibold text-emerald-200">
                                    {{ $presentation['status'] }}
                                </span>
                            @endif
                        </div>
                        <h2 class="mt-2 break-words text-2xl font-semibold tracking-tight sm:text-3xl">{{ $presentation['name'] }}</h2>
                        <p class="mt-1 font-mono text-sm text-slate-300">{{ $presentation['nim'] }}</p>

                        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-300">
                            @if($presentation['program'])
                                <span>{{ $presentation['program'] }}</span>
                            @endif
                            @if($presentation['level'])
                                <span>{{ $presentation['level'] }}</span>
                            @endif
                            @if($presentation['location'])
                                <span>{{ $presentation['location'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($presentation['quick_facts'])
                    <div class="mt-6 grid gap-3 border-t border-white/10 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($presentation['quick_facts'] as $fact)
                            <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $fact['label'] }}</p>
                                <p class="mt-1 font-medium text-white">{{ $fact['value'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <div class="grid items-start gap-6 xl:grid-cols-2">
            @foreach($presentation['sections'] as $section)
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                        <h3 class="font-semibold text-slate-900">{{ $section['title'] }}</h3>
                        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $section['description'] }}</p>
                    </div>
                    <dl class="grid gap-px bg-slate-100 sm:grid-cols-2">
                        @foreach($section['items'] as $item)
                            <div class="min-w-0 bg-white px-6 py-4">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $item['label'] }}</dt>
                                <dd class="mt-1.5 break-words text-sm font-medium leading-6 text-slate-900">{{ $item['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>

        @if($presentation['families'])
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <h3 class="font-semibold text-slate-900">Data Keluarga</h3>
                    <p class="mt-1 text-xs text-slate-500">Anggota keluarga yang tercatat pada profil mahasiswa.</p>
                </div>
                <div class="grid gap-4 p-5 lg:grid-cols-2 xl:grid-cols-3">
                    @foreach($presentation['families'] as $family)
                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                            <div class="border-b border-slate-100 bg-gradient-to-r from-emerald-50 to-white px-5 py-4">
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-emerald-700">{{ $family['role'] }}</span>
                                <h4 class="mt-2 break-words font-semibold text-slate-900">{{ $family['name'] }}</h4>
                            </div>
                            <dl class="divide-y divide-slate-100 px-5">
                                @foreach($family['items'] as $item)
                                    <div class="py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $item['label'] }}</dt>
                                        <dd class="mt-1 break-words text-sm text-slate-800">{{ $item['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($presentation['relationships'])
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <h3 class="font-semibold text-slate-900">Relasi Sevima</h3>
                    <p class="mt-1 text-xs text-slate-500">Endpoint terkait yang dikirim bersama profil mahasiswa.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($presentation['relationships'] as $relationship)
                        <div class="grid gap-1 px-6 py-3 sm:grid-cols-[12rem_minmax(0,1fr)] sm:gap-4">
                            <p class="text-sm font-semibold text-slate-700">{{ $relationship['label'] }}</p>
                            <p class="break-all font-mono text-xs leading-5 text-slate-500">{{ $relationship['url'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if($presentation['additional_fields'] || $presentation['additional_relations'])
            <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
                <div class="border-b border-amber-100 bg-amber-50 px-6 py-4">
                    <h3 class="font-semibold text-amber-950">Data Tambahan dari Sevima</h3>
                    <p class="mt-1 text-xs text-amber-700">Field di luar pemetaan utama tetap ditampilkan otomatis.</p>
                </div>
                <dl class="grid gap-px bg-slate-100 sm:grid-cols-2">
                    @foreach(array_merge($presentation['additional_fields'], $presentation['additional_relations']) as $item)
                        <div class="min-w-0 bg-white px-6 py-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $item['label'] }}</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $item['value'] }}</dd>
                            <p class="mt-1 break-all font-mono text-[10px] text-slate-400">{{ $item['path'] }}</p>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <details class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <summary class="cursor-pointer bg-slate-50 px-6 py-4 text-sm font-semibold text-slate-900">Data teknis lengkap ({{ count($fields) }} field)</summary>
            <div class="border-t border-slate-200">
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
                            @foreach($fields as $field)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-6 py-3 font-mono text-xs font-medium text-emerald-700">{{ $field['path'] }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-xs text-slate-500">{{ $field['type'] }}</td>
                                    <td class="max-w-2xl break-words px-6 py-3 text-slate-800">{{ $field['value'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </details>

        <details class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <summary class="cursor-pointer bg-slate-50 px-6 py-4 text-sm font-semibold text-slate-900">Raw JSON response asli</summary>
            <div class="border-t border-slate-200 bg-slate-950 p-5">
                <pre class="max-h-[36rem] overflow-auto whitespace-pre-wrap break-words text-xs leading-6 text-emerald-200">{{ $rawJson }}</pre>
            </div>
        </details>
    @endif
</div>
@endsection
