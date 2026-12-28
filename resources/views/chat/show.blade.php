@extends('layouts.app', ['judul' => 'Chat'])

@section('content')
    <div class="container narrow chat-page">
        <div class="page-head">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('chat.index') }}">Chat</a>
                <span>/</span>
                <span class="crumb-here">{{ $conversation->otherParty(auth()->id())?->name }}</span>
            </nav>
            <h1>{{ $conversation->otherParty(auth()->id())?->name }}</h1>
            @if ($conversation->product)
                <p>Tentang listing: <a href="{{ route('products.show', $conversation->product->id) }}">{{ $conversation->product->judul }}</a>
                    · Rp {{ number_format($conversation->product->harga, 0, ',', '.') }}</p>
            @endif
        </div>

        <div class="chat-thread" id="chat-thread" role="log" aria-label="Riwayat pesan" aria-relevant="additions"
             tabindex="0" data-url="{{ route('chat.messages', $conversation->id) }}">
            @forelse ($conversation->messages as $message)
                <div data-message-id="{{ $message->id }}" class="chat-bubble {{ $message->sender_id === auth()->id() ? 'mine' : 'theirs' }}">
                    <p>{{ $message->body }}</p>
                    <span>{{ $message->created_at->format('d M H:i') }}@if ($message->sender_id === auth()->id()) · <small @unless ($message->read_at) data-unread @endunless>{{ $message->read_at ? 'Dibaca' : 'Terkirim' }}</small>@endif</span>
                </div>
            @empty
                <div class="state-box" data-empty><p>Belum ada pesan. Kirim pesan untuk memulai percakapan.</p></div>
            @endforelse
        </div>

        <form class="chat-form" method="POST" action="{{ route('chat.store', $conversation->id) }}">
            @csrf
            <input type="text" name="body" maxlength="2000" required aria-label="Tulis pesan" value="{{ old('body') }}"
                   placeholder="Tulis pesan..." autocomplete="off">
            <button class="btn btn-primary" type="submit">Kirim</button>
        </form>
        @error('body')<p class="form-error">{{ $message }}</p>@enderror
        <p class="form-error" id="send-feedback" role="status"></p>
        <p class="form-error" id="sync-feedback" role="status"></p>
    </div>
    <script src="{{ asset('js/chat.js') }}" defer></script>
@endsection
