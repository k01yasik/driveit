/**
 * Кнопка «Добавить в друзья» на странице чужого профиля.
 * Отправляет заявку тем же JSON-маршрутом, что и каталог пользователей,
 * и подменяет кнопку состоянием «Заявка отправлена».
 */
class FriendAction {
  private static bound = false;

  public static init(): void {
    if (FriendAction.bound) return;
    FriendAction.bound = true;
    document.addEventListener('click', (event: Event) => {
      const target = event.target as HTMLElement | null;
      const button = target?.closest?.('[data-friend-action="add"]') as HTMLButtonElement | null;
      if (!button) return;
      event.preventDefault();
      void FriendAction.send(button);
    });
  }

  public static async send(button: HTMLButtonElement): Promise<void> {
    if (button.dataset.pending || button.disabled) return;
    const friendId = button.dataset.friend;
    const url = button.dataset.friendUrl;
    if (!friendId || !url) return;

    button.dataset.pending = 'true';

    const formData = new FormData();
    formData.append('friend_id', friendId);
    const headers: Record<string, string> = { 'X-Requested-With': 'XMLHttpRequest' };
    const token = typeof document !== 'undefined'
      ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      : null;
    if (token) headers['X-CSRF-TOKEN'] = token;

    try {
      const response = await fetch(url, { method: 'POST', body: formData, headers });
      if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
      FriendAction.showOutgoing(button);
    } catch (error) {
      console.error('Friend request failed:', error);
      delete button.dataset.pending;
    }
  }

  private static showOutgoing(button: HTMLButtonElement): void {
    delete button.dataset.pending;
    const template = typeof document !== 'undefined'
      ? document.querySelector<HTMLTemplateElement>('#friend-outgoing-template')
      : null;
    const fragment = template?.content?.cloneNode(true) as DocumentFragment | undefined;
    const replacement = fragment?.firstElementChild ?? null;
    if (replacement) {
      button.replaceWith(replacement);
      return;
    }
    button.dataset.friendAction = 'outgoing';
    button.disabled = true;
    button.textContent = 'Заявка отправлена';
  }
}

document.addEventListener('DOMContentLoaded', () => FriendAction.init());
