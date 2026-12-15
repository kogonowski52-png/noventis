'use strict';

const campaignEditor = document.querySelector('[data-campaign-editor]');
if (campaignEditor) {
    const source = campaignEditor.elements.html;
    const tools = campaignEditor.querySelector('.campaign-editor-tools');
    const status = campaignEditor.querySelector('[data-editor-status]');
    const escape = value => value.replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
    function insert(markup) {
        source.setRangeText(markup, source.selectionStart, source.selectionEnd, 'end');
        source.focus();
        status.textContent = '';
    }
    tools.hidden = false;
    tools.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const tag = button.dataset.insertTag;
        if (tag) {
            insert('<' + tag + '>' + source.value.slice(source.selectionStart, source.selectionEnd) + '</' + tag + '>');
            return;
        }
        if (!button.dataset.insertUrl) return;
        const input = tools.querySelector('[data-editor-url]');
        let url;
        try {
            url = new URL(input.value);
            if (url.protocol !== 'https:' || url.username || url.password) throw new Error();
        } catch {
            status.textContent = 'Wpisz pełny adres HTTPS.';
            input.focus();
            return;
        }
        const label = escape(tools.querySelector('[data-editor-label]').value.trim());
        insert(button.dataset.insertUrl === 'image'
            ? '<img src="' + escape(url.href) + '" alt="' + label + '">'
            : '<a href="' + escape(url.href) + '">' + (label || escape(url.href)) + '</a>');
    });
}

const queue = document.querySelector('[data-mail-poll]');
if (queue) {
    const button = queue.querySelector('[data-poll-toggle]');
    const status = queue.querySelector('[data-poll-status]');
    let running = false;
    let waiting = false;
    let timer;
    function stop() {
        running = false;
        clearTimeout(timer);
        button.textContent = 'Włącz automatyczne przetwarzanie';
    }
    async function tick() {
        if (!running || waiting) return;
        waiting = true;
        try {
            const response = await fetch(window.location.pathname, {
                method: 'POST',
                body: new URLSearchParams({csrf: queue.elements.csrf.value, action: 'tick-json'}),
                credentials: 'same-origin',
                redirect: 'error',
            });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (running) {
                status.textContent = result.error
                    ? 'Wystąpił błąd poczty. Sprawdź historię kampanii lub ustawienia SMTP.'
                    : (result.attempts ? 'Wykonano jeden krok kolejki.' : 'Brak wiadomości gotowych do wysłania w tym kroku.');
            }
        } catch {
            stop();
            status.textContent = 'Zatrzymano automatyczne przetwarzanie. Sprawdź połączenie i sesję administratora.';
        } finally {
            waiting = false;
            if (running) timer = setTimeout(tick, 60000);
        }
    }
    button.hidden = false;
    button.addEventListener('click', () => {
        if (running) {
            stop();
            status.textContent = 'Zatrzymano automatyczne przetwarzanie w tej karcie.';
            return;
        }
        running = true;
        button.textContent = 'Zatrzymaj automatyczne przetwarzanie';
        status.textContent = 'Sprawdzam kolejkę…';
        tick();
    });
}
