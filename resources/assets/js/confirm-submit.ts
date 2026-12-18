document.addEventListener('submit', (event) => {
  const form = (event.target as Element | null)?.closest?.<HTMLFormElement>('[data-confirm-submit]');
  if (!form) return;

  const message = form.dataset.confirm || 'Подтвердите действие';
  if (typeof window !== 'undefined' && !window.confirm(message)) {
    event.preventDefault();
  }
});
