@extends('layouts.app', ['judul' => 'Chat'])

@section('content')
    <div class="container narrow chat-page">
        <div class="page-head">
            <h1>Chat</h1>
            <p>Percakapanmu dengan penjual dan pembeli.</p>
        </div>

        @forelse ($conversations as $conversation)
            @php $lawan = $conversation->otherParty(auth()->id()); @endphp
            <a class="chat-row" href="{{ route('chat.show', $conversation->id) }}">
                <div class="seller-avatar">{{ strtoupper(substr($lawan?->name ?? '?', 0, 1)) }}</div>
                <div class="chat-row-main">
                    <div class="chat-row-top">
                        <strong>{{ $lawan?->name ?? 'Pengguna' }}</strong>
                        <span>{{ $conversation->latestMessage?->created_at?->diffForHumans() }}</span>
                    </div>
                    <div class="chat-row-product">{{ $conversation->product?->judul ?? 'Listing sudah dihapus' }}</div>
                    <div class="chat-row-preview">{{ $conversation->latestMessage?->body ?? 'Belum ada pesan. Mulai percakapan.' }}</div>
                </div>
                @if ($conversation->unreadCountFor(auth()->id()) > 0)
                    <span class="notif-badge">{{ $conversation->unreadCountFor(auth()->id()) }}</span>
                @endif
            </a>
        @empty
            <div class="state-box">
                <p>Belum ada percakapan. Buka listing di Market lalu tekan Chat Penjual.</p>
                <a class="btn btn-primary" href="{{ route('market') }}">Ke Market</a>
            </div>
        @endforelse
    </div>
@endsection
