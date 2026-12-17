import { SuggestLoader, suggestUrl, type SearchSuggestion, type SuggestResult } from './header-search';

async function fetchSuggestions(url: string): Promise<SuggestResult> {
  const response = await fetch(url, {
    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
    cache: 'no-store',
  });
  if (!response.ok) throw new Error(`Search suggest failed: ${response.status}`);
  const payload = await response.json() as {items?: SearchSuggestion[]; total?: number};
  const items = Array.isArray(payload.items) ? payload.items : [];
  const total = typeof payload.total === 'number' ? payload.total : items.length;

  return {items, total};
}

function createSuggestionRow(item: SearchSuggestion): HTMLLIElement {
  const row = document.createElement('li');
  row.className = 'rd-search__result';

  const link = document.createElement('a');
  link.className = 'rd-search__result-link';
  link.href = item.url;

  if (item.image) {
    const photo = document.createElement('img');
    photo.className = 'rd-search__result-photo';
    photo.src = item.image;
    photo.width = 85;
    photo.height = 47;
    photo.alt = '';
    photo.loading = 'lazy';
    link.appendChild(photo);
  }

  const text = document.createElement('span');
  text.className = 'rd-search__result-text';

  const title = document.createElement('strong');
  title.textContent = item.name;
  text.appendChild(title);

  if (item.type) {
    const type = document.createElement('span');
    type.textContent = item.type;
    text.appendChild(type);
  }

  link.appendChild(text);
  row.appendChild(link);

  return row;
}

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

    const examplesList = form.querySelector<HTMLElement>('[data-rd-search-examples]');
    const suggestionsList = form.querySelector<HTMLElement>('[data-rd-search-list]');
    const empty = form.querySelector<HTMLElement>('[data-rd-search-empty]');
    const footer = form.querySelector<HTMLElement>('[data-rd-search-footer]');
    const examples = Array.from(form.querySelectorAll<HTMLElement>('[data-rd-search-example]'));

    const filterExamples = (query: string): void => {
      examples.forEach((example) => {
        const searchableText = [example.dataset.rdSearchExample, example.textContent].join(' ').toLocaleLowerCase('ru');
        example.hidden = !searchableText.includes(query);
      });
    };

    const showExamples = (): void => {
      if (examplesList) examplesList.hidden = false;
      if (suggestionsList) {
        suggestionsList.hidden = true;
        suggestionsList.replaceChildren();
      }
      if (empty) empty.hidden = true;
      if (footer) footer.hidden = true;
    };

    const loader = new SuggestLoader({
      load: (query) => fetchSuggestions(suggestUrl(form.action, query)),
      onState: (state) => {
        filterExamples(state.query.toLocaleLowerCase('ru'));

        if (state.items === null) {
          showExamples();
          return;
        }

        if (suggestionsList) {
          suggestionsList.replaceChildren(...state.items.map(createSuggestionRow));
          suggestionsList.hidden = state.items.length === 0;
        }
        if (examplesList) examplesList.hidden = true;
        if (empty) empty.hidden = state.items.length > 0;
        // «Все результаты» — только когда в карточке показана не вся выдача
        if (footer) {
          footer.hidden = !(state.total !== null && state.total > state.items.length);
        }
      },
    });

    const updateSearch = (): void => {
      clear.hidden = field.value.length === 0;
      filterExamples(field.value.trim().toLocaleLowerCase('ru'));
      loader.update(field.value);
    };

    updateSearch();
    field.addEventListener('input', updateSearch);
    clear.addEventListener('click', () => {
      field.value = '';
      updateSearch();
      field.focus();
    });

    form.addEventListener('keydown', (event) => {
      if (!suggestionsList || suggestionsList.hidden) return;
      if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

      const links = Array.from(suggestionsList.querySelectorAll<HTMLAnchorElement>('a.rd-search__result-link'));
      if (links.length === 0) return;

      event.preventDefault();
      const current = document.activeElement instanceof HTMLAnchorElement ? links.indexOf(document.activeElement) : -1;
      const next = event.key === 'ArrowDown'
        ? (current + 1) % links.length
        : (current <= 0 ? links.length - 1 : current - 1);
      links[next].focus();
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

/**
 * Кнопки «Назад» (data-rd-back): возвращают на страницу, с которой пришёл
 * пользователь. Ссылка в href — запасной путь (главная), если истории нет.
 * Только JS: страницы /search кэшируются nginx по URI, серверный referrer
 * первому посетителю достался бы всем.
 */
function initializeBackLinks(): void {
  document.querySelectorAll<HTMLAnchorElement>('[data-rd-back]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (window.history.length <= 1) return;
      event.preventDefault();
      window.history.back();
    });
  });
}

function initializePage(): void {
  initializeHeader();
  initializeBackLinks();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializePage);
} else {
  initializePage();
}
