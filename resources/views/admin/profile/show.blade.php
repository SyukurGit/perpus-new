@extends('layouts.admin')

@section('header', 'Profil Mahasiswa Sevima')

@section('content')
<div class="space-y-4">

    @if(! $result['ok'])

        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <div class="flex items-start gap-3">
                <div>
                    <p class="font-semibold text-red-900">
                        Data tidak dapat ditampilkan
                    </p>

                    <p class="mt-0.5 text-sm text-red-700">
                        {{ $result['message'] }}
                    </p>

                    @if($result['http_status'])
                        <span class="mt-2 inline-flex rounded bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                            HTTP {{ $result['http_status'] }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

    @else

        {{-- PROFILE HEADER --}}
        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:px-5">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-base font-semibold text-white">
                    {{ $presentation['initials'] }}
                </div>

                <div class="min-w-0 flex-1">

                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="truncate text-lg font-semibold text-slate-900">
                            {{ $presentation['name'] }}
                        </h2>

                        @if($presentation['status'])
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                {{ $presentation['status'] }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                        <span class="font-mono">
                            {{ $presentation['nim'] }}
                        </span>

                        @if($presentation['program'])
                            <span>•</span>
                            <span>{{ $presentation['program'] }}</span>
                        @endif

                        @if($presentation['level'])
                            <span>•</span>
                            <span>{{ $presentation['level'] }}</span>
                        @endif

                        @if($presentation['location'])
                            <span>•</span>
                            <span>{{ $presentation['location'] }}</span>
                        @endif
                    </div>

                </div>
            </div>

            @if($presentation['quick_facts'])
                <div class="grid border-t border-slate-100 sm:grid-cols-2 lg:grid-cols-4">

                    @foreach($presentation['quick_facts'] as $fact)
                        <div class="border-b border-slate-100 px-4 py-2.5 last:border-b-0 sm:border-r lg:border-b-0">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                {{ $fact['label'] }}
                            </p>

                            <p class="mt-0.5 truncate text-xs font-semibold text-slate-900" title="{{ $fact['value'] }}">
                                {{ $fact['value'] }}
                            </p>
                        </div>
                    @endforeach

                </div>
            @endif

        </section>


        {{-- DATA UTAMA --}}
        <div class="grid gap-4 xl:grid-cols-2">

            @foreach($presentation['sections'] as $section)

                <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

                    <div class="border-b border-slate-100 bg-slate-50/60 px-4 py-2.5">
                        <h3 class="text-sm font-semibold text-slate-900">
                            {{ $section['title'] }}
                        </h3>

                        @if($section['description'])
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ $section['description'] }}
                            </p>
                        @endif
                    </div>

                    <dl class="grid sm:grid-cols-2">

                        @foreach($section['items'] as $item)

                            <div class="min-w-0 border-b border-r border-slate-100 px-4 py-2.5">

                                <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                    {{ $item['label'] }}
                                </dt>

                                <dd class="mt-0.5 break-words text-xs font-medium leading-5 text-slate-900">
                                    {{ $item['value'] }}
                                </dd>

                            </div>

                        @endforeach

                    </dl>

                </section>

            @endforeach

        </div>


        {{-- FAMILY --}}
        @if($presentation['families'])

            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-2.5">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Data Keluarga
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Anggota keluarga yang tercatat.
                        </p>
                    </div>

                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                        {{ count($presentation['families']) }} orang
                    </span>
                </div>

                <div class="grid gap-3 p-3 md:grid-cols-2 xl:grid-cols-3">

                    @foreach($presentation['families'] as $family)

                        <article class="rounded-lg border border-slate-200 bg-white">

                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2">

                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-slate-900">
                                        {{ $family['name'] }}
                                    </p>

                                    <p class="text-[10px] font-medium uppercase tracking-wide text-emerald-700">
                                        {{ $family['role'] }}
                                    </p>
                                </div>

                            </div>

                            <dl class="grid grid-cols-2">

                                @foreach($family['items'] as $item)

                                    <div class="min-w-0 border-b border-r border-slate-100 px-3 py-2">

                                        <dt class="text-[9px] font-semibold uppercase tracking-wide text-slate-400">
                                            {{ $item['label'] }}
                                        </dt>

                                        <dd class="mt-0.5 break-words text-[11px] leading-4 text-slate-800">
                                            {{ $item['value'] }}
                                        </dd>

                                    </div>

                                @endforeach

                            </dl>

                        </article>

                    @endforeach

                </div>

            </section>

        @endif


        {{-- RELASI SEVIMA --}}
        @if($presentation['relationships'])

            <details class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

                <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-800">
                    Relasi Sevima
                    <span class="ml-1 text-xs font-normal text-slate-400">
                        ({{ count($presentation['relationships']) }})
                    </span>
                </summary>

                <div class="border-t border-slate-100">

                    @foreach($presentation['relationships'] as $relationship)

                        <div class="grid gap-1 border-b border-slate-100 px-4 py-2.5 md:grid-cols-[10rem_minmax(0,1fr)]">

                            <p class="text-xs font-medium text-slate-700">
                                {{ $relationship['label'] }}
                            </p>

                            <p class="break-all font-mono text-[10px] leading-4 text-slate-500">
                                {{ $relationship['url'] }}
                            </p>

                        </div>

                    @endforeach

                </div>

            </details>

        @endif


        {{-- DATA TAMBAHAN --}}
        @if($presentation['additional_fields'] || $presentation['additional_relations'])

            @php
                $additionalData = array_merge(
                    $presentation['additional_fields'],
                    $presentation['additional_relations']
                );
            @endphp

            <details class="overflow-hidden rounded-lg border border-amber-200 bg-white shadow-sm">

                <summary class="cursor-pointer bg-amber-50/50 px-4 py-3 text-sm font-semibold text-slate-800">
                    Data Tambahan Sevima
                    <span class="ml-1 text-xs font-normal text-slate-400">
                        ({{ count($additionalData) }})
                    </span>
                </summary>

                <dl class="grid border-t border-amber-100 sm:grid-cols-2 xl:grid-cols-3">

                    @foreach($additionalData as $item)

                        <div class="min-w-0 border-b border-r border-slate-100 px-4 py-2.5">

                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                {{ $item['label'] }}
                            </dt>

                            <dd class="mt-0.5 break-words text-xs font-medium text-slate-900">
                                {{ $item['value'] }}
                            </dd>

                            <p class="mt-0.5 truncate font-mono text-[9px] text-slate-400" title="{{ $item['path'] }}">
                                {{ $item['path'] }}
                            </p>

                        </div>

                    @endforeach

                </dl>

            </details>

        @endif


        {{-- DATA TEKNIS --}}
        <details class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-800">
                Data Teknis
                <span class="ml-1 text-xs font-normal text-slate-400">
                    ({{ count($fields) }} field)
                </span>
            </summary>

            <div class="max-h-[28rem] overflow-auto border-t border-slate-100">

                <table class="min-w-full text-xs">

                    <thead class="sticky top-0 bg-slate-50 text-left text-[10px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 font-semibold">Path</th>
                            <th class="px-4 py-2 font-semibold">Tipe</th>
                            <th class="px-4 py-2 font-semibold">Nilai</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @foreach($fields as $field)

                            <tr class="align-top hover:bg-slate-50">

                                <td class="whitespace-nowrap px-4 py-2 font-mono text-[10px] font-medium text-emerald-700">
                                    {{ $field['path'] }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-2 text-[10px] text-slate-500">
                                    {{ $field['type'] }}
                                </td>

                                <td class="max-w-xl break-words px-4 py-2 text-[11px] text-slate-700">
                                    {{ $field['value'] }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </details>


        {{-- RAW JSON --}}
        <details class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">

            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-800">
                Raw JSON Response
            </summary>

            <div class="border-t border-slate-200 bg-slate-950 p-4">
                <pre class="max-h-[28rem] overflow-auto whitespace-pre-wrap break-words font-mono text-[10px] leading-5 text-emerald-300">{{ $rawJson }}</pre>
            </div>

        </details>

    @endif

</div>
@endsection