@extends('layouts.app', ['judul' => 'Chat'])

@section('content')
    <div class="container">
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

        <div class="chat-thread" id="chat-thread">
            @forelse ($conversation->messages as $message)
                <div class="chat-bubble {{ $message->sender_id === auth()->id() ? 'mine' : 'theirs' }}">
                    <p>{{ $message->body }}</p>
                    <span>{{ $message->created_at->format('d M H:i') }}@if ($message->sender_id === auth()->id()) · {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}@endif</span>
                </div>
            @empty
                <div class="state-box"><p>Belum ada pesan. Sapa penjualnya, tanya kondisi akunnya.</p></div>
            @endforelse
        </div>

        <form class="chat-form" method="POST" action="{{ route('chat.store', $conversation->id) }}">
            @csrf
            <input type="text" name="body" maxlength="2000" required autofocus
                   placeholder="Tulis pesan..." autocomplete="off">
            <button class="btn btn-primary" type="submit">Kirim</button>
        </form>
        @error('body')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <script>
    const thread = document.getElementById('chat-thread');
    const form = document.querySelector('.chat-form');
    const input = form.querySelector('[name="body"]');
    const button = form.querySelector('button');

    const messagesUrl = @json(route('chat.messages', $conversation->id));

    const feedback = document.createElement('p');
    feedback.setAttribute('role', 'status');
    form.after(feedback);

    async function loadMessages() {
        const response = await fetch(messagesUrl, {
            headers: {
                'Accept': 'application/json'
            },
            cache: 'no-store'
        });

        if (!response.ok || response.redirected) {
            throw new Error('Gagal mengambil pesan.');
        }

        const data = await response.json();

        thread.replaceChildren();

        data.messages.forEach(message => {
            const bubble = document.createElement('div');

            bubble.className = 'chat-bubble ' +
                (message.is_mine ? 'mine' : 'theirs');

            const body = document.createElement('p');
            body.textContent = message.body;

            const time = document.createElement('span');
            time.textContent = message.time;

            if (message.is_mine) {
                time.textContent += message.is_read
                    ? ' · Dibaca'
                    : ' · Terkirim';
            }

            bubble.append(body, time);
            thread.appendChild(bubble);
        });

        thread.scrollTop = thread.scrollHeight;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!input.value.trim() || button.disabled) return;

        const formData = new FormData(form);

        button.disabled = true;
        input.disabled = true;
        feedback.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (!response.ok || response.redirected) {
                throw new Error('Pesan gagal dikirim.');
            }

            input.value = '';

            try {
                await loadMessages();
            } catch (error) {
                feedback.textContent =
                    'Pesan terkirim. Muat ulang untuk melihatnya.';
            }

        } catch (error) {
            feedback.textContent = error.message;
        } finally {
            button.disabled = false;
            input.disabled = false;
            input.focus();
        }
    });

    thread.scrollTop = thread.scrollHeight;
</script>
@endsection
