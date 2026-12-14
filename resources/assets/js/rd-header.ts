function initializeHeader(): void {
  const header = document.querySelector<HTMLElement>('.rd-header');
  if (!header) return;

  const disclosures = Array.from(header.querySelectorAll<HTMLDetailsElement>('[data-rd-disclosure]'));
  const desktopSearch = header.querySelector<HTMLElement>('.rd-search');
  const desktopResults = desktopSearch?.querySelector<HTMLElement>('[data-rd-search-results]');

  function closeDesktopSearch(): void {
    if (desktopResults) desktopResults.hidden = true;
  }

  disclosures.forEach((disclosure) => {
    const toggle = disclosure.querySelector<HTMLElement>('summary');
    function closeAndRestoreFocus(): void {
      disclosure.open = false;
      toggle?.focus();
    }

    disclosure.addEventListener('toggle', () => {
      if (!disclosure.open) return;
      closeDesktopSearch();
      disclosures.forEach((other) => {
        if (other !== disclosure) other.open = false;
      });
      disclosure.querySelector<HTMLInputElement>('input')?.focus();
    });

    disclosure.querySelector('[data-rd-close]')?.addEventListener('click', closeAndRestoreFocus);
    disclosure.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && disclosure.open) {
        event.preventDefault();
        closeAndRestoreFocus();
      }
    });
  });

  header.querySelectorAll<HTMLFormElement>('[data-rd-search]').forEach((form) => {
    const field = form.querySelector<HTMLInputElement>('input[type="search"]');
    const clear = form.querySelector<HTMLButtonElement>('[data-rd-clear]');
    if (!field || !clear) return;

    const examples = Array.from(form.querySelectorAll<HTMLElement>('[data-rd-search-example]'));
    const updateSearch = (): void => {
      clear.hidden = field.value.length === 0;
      const query = field.value.trim().toLocaleLowerCase('ru');
      examples.forEach((example) => {
        const searchableText = [example.dataset.rdSearchExample, example.textContent].join(' ').toLocaleLowerCase('ru');
        example.hidden = !searchableText.includes(query);
      });
    };

    updateSearch();
    field.addEventListener('input', updateSearch);
    clear.addEventListener('click', () => {
      field.value = '';
      updateSearch();
      field.focus();
    });
  });

  const openDesktopSearch = (): void => {
    if (!desktopResults) return;
    disclosures.forEach((disclosure) => { disclosure.open = false; });
    desktopResults.hidden = false;
  };
  const desktopField = desktopSearch?.querySelector('input');
  desktopField?.addEventListener('focus', openDesktopSearch);
  desktopField?.addEventListener('click', openDesktopSearch);
  desktopSearch?.addEventListener('focusout', (event) => {
    if (event.relatedTarget instanceof Node && desktopSearch.contains(event.relatedTarget)) return;
    closeDesktopSearch();
  });
  desktopSearch?.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || desktopResults?.hidden) return;
    event.preventDefault();
    desktopSearch.querySelector('input')?.focus();
    closeDesktopSearch();
  });

  const readExamples = header.querySelector<HTMLButtonElement>('[data-rd-read-examples]');
  if (readExamples) {
    readExamples.hidden = false;
    readExamples.addEventListener('click', () => {
      header.querySelectorAll('[data-rd-example-unread]').forEach((example) => {
        example.removeAttribute('data-rd-example-unread');
      });
      readExamples.disabled = true;
      readExamples.textContent = 'Прочитано';
    });
  }

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node)) return;
    const target = event.target;
    if (!desktopSearch?.contains(target)) closeDesktopSearch();
    disclosures.forEach((disclosure) => {
      if (!disclosure.contains(target)) disclosure.open = false;
    });
  });

  window.matchMedia('(max-width: 980px)').addEventListener('change', () => {
    closeDesktopSearch();
    disclosures.forEach((disclosure) => { disclosure.open = false; });
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeHeader);
} else {
  initializeHeader();
}
