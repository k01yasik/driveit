export interface SearchSuggestion {
  id: number;
  name: string;
  url: string;
  type?: string | null;
  image?: string | null;
}

export interface SuggestResult {
  items: SearchSuggestion[];
  /** сколько всего записей нашлось (может быть больше, чем в items) */
  total: number;
}

export interface SuggestState {
  query: string;
  /** null — подсказки не запрашивались (короткий запрос или идёт загрузка) */
  items: SearchSuggestion[] | null;
  total: number | null;
  loading: boolean;
}

export const MIN_QUERY_LENGTH = 2;
export const SUGGEST_DELAY_MS = 250;

export function normalizeQuery(value: string): string {
  return value.trim();
}

export function shouldSuggest(query: string): boolean {
  return query.length >= MIN_QUERY_LENGTH;
}

export function suggestUrl(action: string, query: string): string {
  return `${action.replace(/\/+$/, '')}/suggest?search=${encodeURIComponent(query)}`;
}

/**
 * Загрузчик подсказок для панели поиска: debounce, отмена устаревших ответов
 * (по номеру поколения) и пустой список при ошибке сети.
 */
export class SuggestLoader {
  private timer: ReturnType<typeof setTimeout> | null = null;
  private generation = 0;
  private readonly delay: number;

  constructor(private readonly options: {
    delay?: number;
    load: (query: string) => Promise<SuggestResult>;
    onState: (state: SuggestState) => void;
  }) {
    this.delay = options.delay ?? SUGGEST_DELAY_MS;
  }

  update(value: string): void {
    const query = normalizeQuery(value);
    this.clearTimer();
    this.generation += 1;

    if (!shouldSuggest(query)) {
      this.options.onState({ query, items: null, total: null, loading: false });
      return;
    }

    const generation = this.generation;
    this.timer = setTimeout(() => {
      this.timer = null;
      void this.run(query, generation);
    }, this.delay);
  }

  private async run(query: string, generation: number): Promise<void> {
    this.options.onState({ query, items: null, total: null, loading: true });

    let items: SearchSuggestion[] = [];
    let total = 0;
    try {
      const result = await this.options.load(query);
      items = Array.isArray(result.items) ? result.items : [];
      total = Number.isFinite(result.total) ? result.total : items.length;
    } catch {
      items = [];
      total = 0;
    }

    if (generation !== this.generation) return;
    this.options.onState({ query, items, total, loading: false });
  }

  private clearTimer(): void {
    if (this.timer !== null) {
      clearTimeout(this.timer);
      this.timer = null;
    }
  }
}
