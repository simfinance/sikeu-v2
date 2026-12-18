@extends('errors.layout')

@section('extra')
    @php
        try {
            $suggestion = app(\App\Services\NotFoundSuggester::class)->suggest(request(), auth()->user());
        } catch (\Throwable) {
            $suggestion = ['matches' => [], 'available' => []];
        }
    @endphp

    @if ($suggestion['matches'])
        <div class="err-suggest">
            <p class="err-suggest-title">Mungkin yang Anda cari</p>
            <div class="err-suggest-list">
                @foreach ($suggestion['matches'] as $page)
                    <a href="{{ $page['url'] }}" class="err-suggest-link">{{ $page['name'] }} &rarr;</a>
                @endforeach
            </div>
        </div>
    @elseif ($suggestion['available'])
        <div class="err-suggest">
            <p class="err-suggest-title">Halaman yang tersedia untuk Anda</p>
            <div class="err-suggest-list">
                @foreach ($suggestion['available'] as $page)
                    <a href="{{ $page['url'] }}" class="err-suggest-link">{{ $page['name'] }} &rarr;</a>
                @endforeach
            </div>
        </div>
    @endif
@endsection