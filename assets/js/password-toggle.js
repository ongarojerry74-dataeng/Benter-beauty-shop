(() => {
  const setup = () => {
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
      if (button.dataset.passwordToggleReady) return;
      button.dataset.passwordToggleReady = 'true';
      button.dataset.passwordToggleBase = button.getAttribute('aria-label') || 'Show password';

      button.addEventListener('click', () => {
        const input = button.parentElement?.querySelector('input[type="password"], input[type="text"]');
        if (!input) return;

        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        const label = button.dataset.passwordToggleBase;
        const actionLabel = showing ? label : label.replace(/^Show/, 'Hide');
        button.setAttribute('aria-pressed', String(!showing));
        button.setAttribute('aria-label', actionLabel);
        button.title = actionLabel;
        const textLabel = button.querySelector('[data-password-toggle-label]');
        if (textLabel) textLabel.textContent = showing ? 'Show' : 'Hide';
      });
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setup, { once: true });
  } else {
    setup();
  }
  document.addEventListener('section:loaded', setup);
})();
