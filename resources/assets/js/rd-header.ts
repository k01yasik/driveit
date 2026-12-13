function initializeHeader(): void {
  const header = document.querySelector<HTMLElement>('.rd-header');
  if (!header) return;

  const disclosures = Array.from(header.querySelectorAll<HTMLDetailsElement>('[data-rd-disclosure]'));
  disclosures.forEach((disclosure) => {
    disclosure.addEventListener('toggle', () => {
      if (!disclosure.open) return;
      disclosures.forEach((other) => {
        if (other !== disclosure) other.open = false;
      });
      disclosure.querySelector<HTMLInputElement>('input')?.focus();
    });
  });

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node)) return;
    disclosures.forEach((disclosure) => {
      if (!disclosure.contains(event.target as Node)) disclosure.open = false;
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    disclosures.forEach((disclosure) => {
      if (!disclosure.open) return;
      const hasFocus = disclosure.contains(document.activeElement);
      disclosure.open = false;
      if (hasFocus) disclosure.querySelector<HTMLElement>('summary')?.focus();
    });
  });

  // A mobile panel should not reappear after resizing back from desktop.
  window.matchMedia('(max-width: 980px)').addEventListener('change', () => {
    disclosures.forEach((disclosure) => { disclosure.open = false; });
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeHeader);
} else {
  initializeHeader();
}
