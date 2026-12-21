@extends('layouts.attendance')

@section('scripts')
<script src="{{ asset('js/attendance.js?time=') }}{{ time() }}" defer></script>
<style>
.attendance-ticker {
    position: fixed;
    bottom: 0;
    left: 0;
    width: 100%;
    overflow: hidden;
    color: #fff;
    padding: 12px 0;
    z-index: 9999;
    white-space: nowrap;
}

.ticker-content {
    display: inline-block;
    padding-left: 100%;
    animation: ticker 25s linear infinite;
}

.ticker-content span {
    font-size: 16px;
    font-weight: 600;
}

@keyframes ticker {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-100%);
    }
}
</style>
@endsection

@section('content')
<attendance-component :count="{{ $count }}" :event="{{ $event }}" allowed="{{ $allowed }}" venue="{{ $venue }}"/>
@endsection

@section('footer')
@php
    $countData = json_decode($count, true);
    $ticketColor = $countData[0]['ticket_color'] ?? '#006400';
    $eventDate = $countData[0]['event_date'] ?? 'the scheduled date';
@endphp
<footer class="footer shadow">
    <div class="attendance-ticker"
         style="background-color: {{ $ticketColor }}">
        <div class="ticker-content">
            <span>
                📢 NOTICE: This page is exclusively for {{ $venue }} attendance
                on {{ $eventDate }} ONLY. Attendance for other venues or dates is not accepted here.
            </span>
        </div>
    </div>

    <div class="py-2 px-2">
        <span class="text-muted float-end">
            Today is {{ $member_current_date->format('l') }}
            {{ $guest_current_date->format('jS \of F Y') }}
            {{ date('h:i:s A') }}
        </span>
    </div>
</footer>
@endsection