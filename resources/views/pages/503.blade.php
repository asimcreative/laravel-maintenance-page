@extends('maintenance::layout')

@section('icon')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        <path d="M8 40h32"/>
        <path d="M14 40 21 8h6l7 32"/>
        <path d="M17.5 26h13"/>
        <path d="M19.5 17h9"/>
    </svg>
@endsection

@section('details')
    @if ($page->returnsAt || $page->returnText || $page->retryAfterForHumans())
        <div class="mp-details" role="status">
            @if ($page->returnsAt)
                <p>{!! __('maintenance::messages.expected_back', ['time' => '<time datetime="'.e($page->returnsAtIso()).'"><strong>'.e($page->returnsAtFormatted()).'</strong></time>']) !!}</p>
            @elseif ($page->returnText)
                <p>{{ __('maintenance::messages.expected_back_text', ['time' => $page->returnText]) }}</p>
            @else
                <p>{{ __('maintenance::messages.retry_after', ['time' => $page->retryAfterForHumans()]) }}</p>
            @endif
        </div>
    @endif
@endsection
