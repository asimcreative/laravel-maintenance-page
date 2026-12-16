<?php

declare(strict_types=1);

return [

    '503' => [
        'title' => 'We’ll be right back',
        'message' => 'We are doing some scheduled maintenance to make things better. Thanks for your patience.',
    ],

    '404' => [
        'title' => 'Page not found',
        'message' => 'The page you are looking for does not exist, or it has been moved.',
    ],

    '419' => [
        'title' => 'Page expired',
        'message' => 'Your session timed out for security reasons. Go back, refresh the page and try again.',
    ],

    '429' => [
        'title' => 'Too many requests',
        'message' => 'You have sent a lot of requests in a short time. Please wait a moment and try again.',
    ],

    '500' => [
        'title' => 'Something went wrong',
        'message' => 'An unexpected error happened on our side. Please try again in a few minutes.',
    ],

    '4xx' => [
        'message' => 'The request could not be completed.',
    ],

    '5xx' => [
        'message' => 'The server could not complete the request. Please try again later.',
    ],

    'status_code' => 'Status code',
    'home' => 'Back to homepage',
    'go_back' => 'Go back',
    'contact' => 'Contact support',
    'expected_back' => 'Expected back by :time',
    'expected_back_text' => 'Expected back: :time',
    'retry_after' => 'Please try again in :time.',
    'refresh_note' => 'This page checks again automatically every :seconds second.|This page checks again automatically every :seconds seconds.',

];
