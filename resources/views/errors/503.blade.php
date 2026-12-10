@extends('errors.layout')

@section('title', 'Down for a moment')

@section('eyebrow', '503 · Down for a moment')

@section('headline', "The kitchen's closed.")

@section('copy', "We're doing a bit of tidying behind the pass. Nothing to fix on your side — the Menu and your plans are safe. Try again in a minute.")

@section('art')
    <svg viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <ellipse cx="96" cy="126" rx="56" ry="9" fill="#E8DFD0" stroke="#29372E" stroke-width="2.2" />
        <path d="M50 126c0-30 20-50 46-50s46 20 46 50" fill="#FFFFFF" stroke="#29372E" stroke-width="2.4" stroke-linejoin="round" />
        <path d="M96 76v-9" stroke="#29372E" stroke-width="2.6" stroke-linecap="round" />
        <circle cx="96" cy="61" r="5.5" fill="#B85C42" stroke="#29372E" stroke-width="2.2" />
        <path d="M101 65l22 15" stroke="#29372E" stroke-width="1.8" stroke-linecap="round" />
        <g transform="rotate(-8 142 90)">
            <rect x="124" y="79" width="34" height="22" rx="4" fill="#F3DCA4" stroke="#29372E" stroke-width="2" />
            <path d="M131 87h20M131 93h14" stroke="#29372E" stroke-width="1.8" stroke-linecap="round" />
        </g>
    </svg>
@endsection

@section('actions')
    <button class="btn btn-primary" type="button" onclick="location.reload()">Try again</button>
    <a class="btn btn-secondary" href="/today">Back to Today</a>
@endsection
