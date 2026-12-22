@extends('layouts.app', ['judul' => 'Notifikasi'])

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Notifikasi</h1>
            <p>Pesan baru, perubahan status listing, dan kabar top up.</p>
        </div>

        <form method="POST" action="{{ route('notifications.readAll') }}" class="notif-actions">
            @csrf
            <button class="btn btn-secondary btn-sm" type="submit">Tandai semua dibaca</button>
        </form>

        @forelse ($notifications as $notification)
            <a class="chat-row {{ $notification->read_at ? '' : 'unread' }}"
               href="{{ route('notifications.open', $notification->id) }}">
                <div class="chat-row-main">
                    <div class="chat-row-top">
                        <strong>{{ $notification->title }}</strong>
                        <span>{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="chat-row-preview">{{ $notification->body }}</div>
                </div>
                @unless ($notification->read_at)
                    <span class="notif-dot" aria-label="Belum dibaca"></span>
                @endunless
            </a>
        @empty
            <div class="state-box"><p>Belum ada notifikasi.</p></div>
        @endforelse

        {{ $notifications->links() }}
    </div>
@endsection
