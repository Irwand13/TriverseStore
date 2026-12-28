(() => {
    const thread = document.getElementById('chat-thread');
    const form = document.querySelector('.chat-form');
    const input = form.elements.body;
    const button = form.querySelector('button');
    const feedback = document.getElementById('send-feedback');

    function addMessage(message) {
        thread.querySelector('[data-empty]')?.remove();
        const bubble = document.createElement('div');
        bubble.dataset.messageId = message.id;
        bubble.className = 'chat-bubble ' + (message.is_mine ? 'mine' : 'theirs');
        const body = document.createElement('p');
        body.textContent = message.body;
        const time = document.createElement('span');
        time.textContent = message.time;
        if (message.is_mine) time.textContent += message.is_read ? ' · Dibaca' : ' · Terkirim';
        bubble.append(body, time);
        thread.append(bubble);
    }

    async function fetchJson(url, options) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(url, {
                ...options,
                headers: {Accept: 'application/json'},
                cache: 'no-store',
                signal: controller.signal,
            });
            if (response.redirected || [401, 419].includes(response.status)) {
                throw new Error('Sesi berakhir. Salin draf lalu masuk kembali.');
            }
            if (response.status === 422) throw new Error('Isi pesan antara 1 dan 2000 karakter.');
            if (!response.ok) throw new Error('Chat belum bisa diakses. Coba lagi nanti.');
            return await response.json();
        } finally {
            clearTimeout(timeout);
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        if (!input.value.trim()) {
            feedback.textContent = 'Isi pesan terlebih dahulu.';
            input.focus();
            return;
        }
        button.disabled = true;
        input.readOnly = true;
        feedback.textContent = '';
        try {
            const data = await fetchJson(form.action, {method: 'POST', body: new FormData(form)});
            addMessage(data.sent);
            thread.scrollTop = thread.scrollHeight;
            input.value = '';
        } catch (error) {
            feedback.textContent = error instanceof TypeError || error.name === 'AbortError'
                ? 'Pengiriman belum terkonfirmasi. Periksa koneksi dan riwayat chat sebelum mengirim lagi.'
                : error.message;
        } finally {
            button.disabled = false;
            input.readOnly = false;
            input.focus({preventScroll: true});
        }
    });
    thread.scrollTop = thread.scrollHeight;
})();
