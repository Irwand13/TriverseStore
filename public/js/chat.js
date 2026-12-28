(() => {
    const thread = document.getElementById('chat-thread');
    const form = document.querySelector('.chat-form');
    const input = form.elements.body;
    const button = form.querySelector('button');
    const feedback = document.getElementById('send-feedback');
    const syncFeedback = document.getElementById('sync-feedback');
    // Hanya polling yang memajukan kursor agar balasan yang mendahului POST tetap terambil.
    let afterId = Number(thread.lastElementChild?.dataset.messageId || 0);
    let polling = false;

    function addMessage(message) {
        if (thread.querySelector(`[data-message-id="${message.id}"]`)) return;
        thread.querySelector('[data-empty]')?.remove();
        const bubble = document.createElement('div');
        bubble.dataset.messageId = message.id;
        bubble.className = 'chat-bubble ' + (message.is_mine ? 'mine' : 'theirs');
        const body = document.createElement('p');
        body.textContent = message.body;
        const time = document.createElement('span');
        time.textContent = message.time;
        if (message.is_mine) {
            const receipt = document.createElement('small');
            receipt.textContent = message.is_read ? 'Dibaca' : 'Terkirim';
            if (!message.is_read) receipt.dataset.unread = '';
            time.append(' · ', receipt);
        }
        bubble.append(body, time);
        let next = null;
        let previous = thread.lastElementChild;
        while (previous && Number(previous.dataset.messageId) > message.id) {
            next = previous;
            previous = previous.previousElementSibling;
        }
        thread.insertBefore(bubble, next);
    }

    async function poll() {
        if (polling || document.hidden) return;
        polling = true;
        try {
            const url = new URL(thread.dataset.url);
            url.searchParams.set('after_id', afterId);
            const data = await fetchJson(url);
            const nearBottom = thread.scrollHeight - thread.clientHeight - thread.scrollTop < 32;
            for (const message of data.messages) {
                addMessage(message);
                afterId = message.id;
            }
            if (nearBottom && data.messages.length) thread.scrollTop = thread.scrollHeight;
            for (const receipt of thread.querySelectorAll('[data-unread]')) {
                if (Number(receipt.closest('[data-message-id]').dataset.messageId) <= data.read_through) {
                    receipt.textContent = 'Dibaca';
                    delete receipt.dataset.unread;
                }
            }
            for (const badge of document.querySelectorAll('[data-notification-count]')) {
                badge.textContent = data.unread_notifications;
                badge.hidden = data.unread_notifications === 0;
            }
            syncFeedback.textContent = '';
        } catch (error) {
            syncFeedback.textContent = error instanceof TypeError || error.name === 'AbortError'
                ? 'Koneksi terputus. Chat akan diperbarui saat tersambung kembali.'
                : error.message;
        } finally {
            polling = false;
        }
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
    setInterval(poll, 3000);
    document.addEventListener('visibilitychange', poll);
    window.addEventListener('online', poll);
})();
