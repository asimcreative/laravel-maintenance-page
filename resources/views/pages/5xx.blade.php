@extends('maintenance::layout')

@section('icon')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        <rect x="8" y="8" width="32" height="13" rx="3"/>
        <rect x="8" y="27" width="32" height="13" rx="3"/>
        <path d="M14 14.5h.01"/>
        <path d="M14 33.5h.01"/>
    </svg>
@endsection

@section('details')
    @if ($page->retryAfterForHumans())
        <div class="mp-details" role="status">
            <p>{{ __('maintenance::messages.retry_after', ['time' => $page->retryAfterForHumans()]) }}</p>
        </div>
    @endif
@endsection
