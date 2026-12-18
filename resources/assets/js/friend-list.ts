/**
 * Действия в списках друзей и заявок: принять, отклонить, отменить заявку, удалить друга.
 * Формы работают и без JS (обычный POST/DELETE с редиректом); модуль перехватывает submit,
 * отправляет fetch с X-Requested-With, убирает строку и обновляет счётчик без перезагрузки.
 */
export class FriendList {
  private static bound = false;

  public static init(): void {
    if (FriendList.bound) return;
    FriendList.bound = true;
    document.addEventListener('submit', (event: Event) => {
      const target = event.target as HTMLElement | null;
      const form = target?.closest?.('[data-friend-action-form]') as HTMLFormElement | null;
      if (!form) return;
      event.preventDefault();
      void FriendList.submit(form);
    });
  }

  public static async submit(form: HTMLFormElement): Promise<void> {
    if (form.dataset.pending || form.dataset.done) return;
    form.dataset.pending = 'true';
    const buttons = Array.from(form.querySelectorAll<HTMLButtonElement>('button'));
    buttons.forEach((button) => { button.disabled = true; });

    const headers: Record<string, string> = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
    const token = typeof document !== 'undefined'
      ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      : null;
    if (token) headers['X-CSRF-TOKEN'] = token;

    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers });
      if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
      FriendList.removeRow(form);
    } catch (error) {
      console.error('Friend action failed:', error);
      delete form.dataset.pending;
      buttons.forEach((button) => { button.disabled = false; });
      FriendList.showError(form);
    }
  }

  private static removeRow(form: HTMLFormElement): void {
    delete form.dataset.pending;
    form.dataset.done = 'true';
    const row = form.closest('[data-friend-row]');
    const list = form.closest('[data-friend-list]');
    row?.remove();
    const key = form.dataset.countKey;
    if (key) FriendList.decrementCounter(key);
    if (list && !list.querySelector('[data-friend-row]')) FriendList.showEmpty(list);
  }

  private static decrementCounter(key: string): void {
    if (typeof document === 'undefined') return;
    const counter = document.querySelector(`[data-friend-count="${key}"]`);
    if (!counter) return;
    const value = Number.parseInt(counter.textContent ?? '', 10);
    if (Number.isNaN(value)) return;
    counter.textContent = String(Math.max(0, value - 1));
  }

  private static showEmpty(list: Element): void {
    if (typeof document === 'undefined') return;
    const rows = list.querySelector('[data-friend-rows]');
    if (!rows || rows.querySelector('[data-friend-empty-state]')) return;
    const template = list.querySelector('template[data-friend-empty]') as HTMLTemplateElement | null;
    list.querySelector('[data-friend-pagination]')?.remove();
    if (!template) return;
    rows.appendChild(template.content.cloneNode(true));
  }

  private static showError(form: HTMLFormElement): void {
    if (typeof document === 'undefined') return;
    const row = form.closest('[data-friend-row]');
    if (!row) return;
    let message = row.querySelector('[data-friend-error]') as HTMLElement | null;
    if (!message) {
      message = document.createElement('p');
      message.className = 'rd-friends-error';
      message.setAttribute('data-friend-error', '');
      message.setAttribute('role', 'alert');
      row.appendChild(message);
    }
    message.textContent = 'Не удалось выполнить действие. Попробуйте ещё раз.';
  }
}

document.addEventListener('DOMContentLoaded', () => FriendList.init());
