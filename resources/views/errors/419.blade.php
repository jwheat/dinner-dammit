@extends('errors.layout')

@section('title', 'Session expired')

@section('eyebrow', '419 · Session expired')

@section('headline', 'That one went cold.')

@section('copy', 'You were away long enough that your session expired — nothing you did wrong. Head back to Today and try again.')

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <ellipse cx="88" cy="126" rx="38" ry="7" fill="#E8DFD0" stroke="#29372E" stroke-width="2.2" />
        <path d="M62 72h52v34a14 14 0 0 1-14 14H76a14 14 0 0 1-14-14z" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" stroke-linejoin="round" />
        <ellipse cx="88" cy="72" rx="26" ry="6" fill="#F8F5ED" stroke="#29372E" stroke-width="2.4" />
        <path d="M116 82h6a11 11 0 0 1 0 22h-6" stroke="#29372E" stroke-width="2.4" stroke-linecap="round" />
        <path d="M80 58c-4-6 4-9 0-15" stroke="#9B9589" stroke-width="2.2" stroke-linecap="round" />
        <path d="M96 56c-4-6 4-9 0-15" stroke="#9B9589" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="150" cy="40" r="16" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <path d="M150 31v9l6 4" stroke="#29372E" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
@endsection

@section('actions')
    <a class="btn btn-primary" href="/today">Back to Today</a>
    <button class="btn btn-secondary" type="button" onclick="location.reload()">Reload the page</button>
@endsection
