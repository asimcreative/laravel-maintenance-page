@extends('maintenance::layout')

@section('icon')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        <path d="M13 6h22"/>
        <path d="M13 42h22"/>
        <path d="M16 6c0 8 8 12 8 18s-8 10-8 18"/>
        <path d="M32 6c0 8-8 12-8 18s8 10 8 18"/>
    </svg>
@endsection

@section('details')
    @if ($page->retryAfterForHumans())
        <div class="mp-details" role="status">
            <p>{{ __('maintenance::messages.retry_after', ['time' => $page->retryAfterForHumans()]) }}</p>
        </div>
    @endif
@endsection
