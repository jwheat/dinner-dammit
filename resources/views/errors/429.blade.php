@extends('errors.layout')

@section('title', 'Too many requests')

@section('eyebrow', '429 · Too many requests')

@section('headline', 'Easy there, chef.')

@section('copy', 'That is a lot of attempts in a short space of time, so we are pacing things for a minute. Give it a moment, then try again.')

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <ellipse cx="100" cy="128" rx="48" ry="9" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <ellipse cx="100" cy="116" rx="43" ry="8" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <ellipse cx="100" cy="104" rx="38" ry="7.5" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <ellipse cx="100" cy="93" rx="33" ry="7" fill="#F8F5ED" stroke="#29372E" stroke-width="2.4" />
        <g transform="rotate(-16 112 74)">
            <ellipse cx="112" cy="74" rx="30" ry="6.5" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        </g>
        <path d="M143 62c5 4 6 10 3 15" stroke="#B85C42" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 6" />
    </svg>
@endsection

@section('actions')
    <a class="btn btn-primary" href="/today">Back to Today</a>
    <button class="btn btn-secondary" type="button" onclick="history.back()">Go back</button>
@endsection
