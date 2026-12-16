@extends('maintenance::layout')

@section('icon')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        <circle cx="24" cy="24" r="17"/>
        <path d="M24 14v10l7 4"/>
    </svg>
@endsection

@section('actions')
    @if ($page->backUrl)
        <a class="mp-button mp-button-secondary" href="{{ $page->backUrl }}">{{ __('maintenance::messages.go_back') }}</a>
    @endif
@endsection
