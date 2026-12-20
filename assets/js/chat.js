(() => {
  const config = window.BENTER_CHAT;
  if (!config?.url) return;

  const setup = () => {
    if (document.getElementById('chat-widget')) return;

    const widget = document.createElement('div');
    widget.id = 'chat-widget';
    widget.innerHTML = `
      <button id="chat-launcher" class="chat-launcher" type="button" aria-label="Open Benter Beauty assistant" aria-expanded="false">💬</button>
      <section id="chat-panel" class="chat-panel" aria-label="Benter Beauty assistant" hidden>
        <header class="chat-header">
          <div><strong>Benter Beauty Assistant</strong><small>Ask about services and bookings</small></div>
          <button id="chat-close" type="button" aria-label="Close chat">×</button>
        </header>
        <div id="chat-messages" class="chat-messages" aria-live="polite">
          <div class="chat-message chat-assistant">Hello! How can I help you today?</div>
        </div>
        <form id="chat-form" class="chat-form">
          <input id="chat-input" type="text" maxlength="2000" placeholder="Type your question..." aria-label="Chat message" autocomplete="off" required>
          <button type="submit" aria-label="Send message">Send</button>
        </form>
      </section>`;
    document.body.appendChild(widget);

    const launcher = widget.querySelector('#chat-launcher');
    const panel = widget.querySelector('#chat-panel');
    const close = widget.querySelector('#chat-close');
    const form = widget.querySelector('#chat-form');
    const input = widget.querySelector('#chat-input');
    const messages = widget.querySelector('#chat-messages');
    const history = [];

    const setOpen = open => {
      panel.hidden = !open;
      launcher.setAttribute('aria-expanded', String(open));
      launcher.setAttribute('aria-label', open ? 'Close Benter Beauty assistant' : 'Open Benter Beauty assistant');
      if (open) input.focus();
    };

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));

    const addMessage = (text, role) => {
      const bubble = document.createElement('div');
      bubble.className = `chat-message chat-${role}`;
      bubble.textContent = text;
      messages.appendChild(bubble);
      messages.scrollTop = messages.scrollHeight;
      return bubble;
    };

    form.addEventListener('submit', async event => {
      event.preventDefault();
      const message = input.value.trim();
      if (!message) return;

      input.value = '';
      input.disabled = true;
      form.querySelector('button').disabled = true;
      addMessage(message, 'user');
      const pending = addMessage('Thinking...', 'assistant');

      try {
        const response = await fetch(config.url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ csrf: config.csrf, message, history }),
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.message || 'The chatbot could not respond.');
        pending.textContent = data.message;
        history.push({ role: 'user', content: message }, { role: 'assistant', content: data.message });
        if (history.length > 12) history.splice(0, history.length - 12);
      } catch (error) {
        pending.textContent = error.message || 'The chatbot is temporarily unavailable.';
        pending.classList.add('chat-error');
      } finally {
        input.disabled = false;
        form.querySelector('button').disabled = false;
        input.focus();
        messages.scrollTop = messages.scrollHeight;
      }
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setup, { once: true });
  } else {
    setup();
  }
})();
