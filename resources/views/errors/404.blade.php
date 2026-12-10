@extends('errors.layout')

@section('title', 'Not found')

@section('eyebrow', '404 · Not found')

@section('headline', "Whatever you're looking for isn't in the fridge either.")

@section('copy', 'The page moved, never existed, or was eaten. Nothing is broken — the link is just hungry.')

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <rect x="40" y="20" width="72" height="118" rx="10" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <path d="M40 60h72" stroke="#29372E" stroke-width="2.4" />
        <path d="M48 90h56" stroke="#9B9589" stroke-width="2" stroke-linecap="round" />
        <path d="M48 114h56" stroke="#9B9589" stroke-width="2" stroke-linecap="round" />
        <circle cx="76" cy="85" r="4.5" fill="#788B70" stroke="#3C4F35" stroke-width="1.6" />
        <path d="M118 28 L152 40 L152 126 L118 138 Z" fill="#E8DFD0" stroke="#29372E" stroke-width="2.4" stroke-linejoin="round" />
        <path d="M138 68v16" stroke="#29372E" stroke-width="5" stroke-linecap="round" />
        <path d="M159 62c3 6 3 44 0 50" stroke="#B85C42" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 7" />
    </svg>
@endsection

@section('actions')
    <a class="btn btn-primary" href="/today">Back to Today</a>
    <button class="btn btn-secondary" type="button" onclick="history.back()">Go back</button>
@endsection
