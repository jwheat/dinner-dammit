@extends('errors.layout')

@section('title', 'Not your kitchen')

@section('eyebrow', '403 · Forbidden')

@section('headline', "That's not your kitchen.")

@section('copy', "You don't have access to this page. If someone invited you, ask the owner of that Kitchen to check your permissions.")

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <rect x="34" y="18" width="86" height="120" rx="10" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" />
        <path d="M34 58h86" stroke="#29372E" stroke-width="2.4" />
        <path d="M104 34v12" stroke="#29372E" stroke-width="5" stroke-linecap="round" />
        <path d="M104 82v12" stroke="#29372E" stroke-width="5" stroke-linecap="round" />
        <path d="M69 92v-8a8 8 0 0 1 16 0v8" stroke="#29372E" stroke-width="2.6" stroke-linecap="round" />
        <rect x="63" y="92" width="28" height="22" rx="5" fill="#E8DFD0" stroke="#29372E" stroke-width="2.4" />
        <circle cx="77" cy="102" r="2.6" fill="#29372E" />
        <path d="M77 104v5" stroke="#29372E" stroke-width="2.2" stroke-linecap="round" />
    </svg>
@endsection

@section('actions')
    <a class="btn btn-primary" href="/today">Back to Today</a>
    <button class="btn btn-secondary" type="button" onclick="history.back()">Go back</button>
@endsection
