@extends('layouts.app')

@section('title', 'Telegram Alerts — ALORA')
@section('eyebrow', 'NOTIFICATIONS')
@section('heading', 'Telegram Alerts')
@section('subheading', 'Receive new requests and decisions in your own Telegram chat.')

@section('content')
@php $button = 'inline-block px-7 py-3 rounded-[28px] bg-[#beff50] hover:bg-[#b2f542] text-[#14140f] text-[15px] font-medium cursor-pointer'; @endphp
<section class="rounded-[28px] bg-[#f5f5eb] p-7 sm:p-9 space-y-5 max-w-2xl">
    @if(! $isConfigured)
        <h2 class="text-[22px] font-medium">Not set up yet</h2>
        <p class="text-[14px] text-[#6e6e64]">This site has no Telegram bot token, so alerts appear only inside ALORA.</p>
    @elseif(session('telegram_link'))
        <h2 class="text-[22px] font-medium">Open Telegram and press Start</h2>
        <p class="text-[14px] text-[#6e6e64]">The link works once and expires in 15 minutes. A confirmation appears in ALORA when the chat is connected.</p>
        <a href="{{ session('telegram_link') }}" target="_blank" rel="noopener noreferrer" class="{{ $button }}">Open Telegram &rarr;</a>
    @elseif($isConnected)
        <h2 class="text-[22px] font-medium">Connected as {{ auth()->user()->name }}</h2>
        <p class="text-[14px] text-[#6e6e64]">Alerts contain the request type, employee, dates and a link. The reason for a request stays in ALORA.</p>
        <div class="flex flex-wrap items-center gap-5">
            <form method="POST" action="{{ route('telegram.test') }}">@csrf<button type="submit" class="{{ $button }}">Send Test Alert</button></form>
            <form method="POST" action="{{ route('telegram.disconnect') }}">@csrf @method('DELETE')<button type="submit" class="text-[14px] font-medium border-b border-[#14140f] pb-0.5 cursor-pointer">Disconnect</button></form>
        </div>
    @else
        <h2 class="text-[22px] font-medium">Not connected</h2>
        <p class="text-[14px] text-[#6e6e64]">One Telegram chat follows one ALORA account. Connecting another account moves the alerts to it.</p>
        <form method="POST" action="{{ route('telegram.connect') }}">@csrf<button type="submit" class="{{ $button }}">Connect Telegram</button></form>
    @endif
</section>
@endsection
