@extends('errors.layout')

@section('title', 'Something went wrong')

@section('eyebrow', '500 · Something went wrong')

@section('headline', 'Something boiled over.')

@section('copy', "That one is on us, not you. The error has been logged. Give it another go — or head back to Today while we wipe the stove.")

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <path d="M30 134h140" stroke="#29372E" stroke-width="2.6" stroke-linecap="round" />
        <path d="M66 130c10-6 18 2 28-2 10-4 18 2 28-2 6-2 10 0 12 1" stroke="#B85C42" stroke-width="2.4" stroke-linecap="round" />
        <path d="M84 126c1-7 7-7 8 0" stroke="#EAB648" stroke-width="3" stroke-linecap="round" />
        <path d="M112 126c1-7 7-7 8 0" stroke="#EAB648" stroke-width="3" stroke-linecap="round" />
        <path d="M68 78h64l-6 44H74z" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" stroke-linejoin="round" />
        <rect x="62" y="70" width="76" height="9" rx="4.5" fill="#F8F5ED" stroke="#29372E" stroke-width="2.4" />
        <path d="M62 86h-8a6 6 0 0 0 0 12h8" stroke="#29372E" stroke-width="2.4" stroke-linecap="round" />
        <path d="M138 86h8a6 6 0 0 1 0 12h-8" stroke="#29372E" stroke-width="2.4" stroke-linecap="round" />
        <path d="M78 62c0-14 44-14 44 0" fill="#E8DFD0" stroke="#29372E" stroke-width="2.4" stroke-linejoin="round" />
        <path d="M100 53v-5" stroke="#29372E" stroke-width="2.4" stroke-linecap="round" />
        <circle cx="100" cy="45" r="4.5" fill="#B85C42" stroke="#29372E" stroke-width="2" />
        <path d="M70 62c-6-8 4-13-2-21" stroke="#9B9589" stroke-width="2.2" stroke-linecap="round" />
        <path d="M130 62c6-8-4-13 2-21" stroke="#9B9589" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="144" cy="118" r="3" fill="#A64B35" />
        <circle cx="151" cy="127" r="2.2" fill="#A64B35" />
    </svg>
@endsection

@section('actions')
    <a class="btn btn-primary" href="/today">Back to Today</a>
    <button class="btn btn-secondary" type="button" onclick="location.reload()">Try again</button>
@endsection
