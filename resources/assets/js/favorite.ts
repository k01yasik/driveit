const ADD_URL = '/user/favorite/add';
const REMOVE_URL = '/user/favorite/remove';

function applyState(button: HTMLElement, counter: HTMLElement, liked: boolean, count: number | null): void {
  button.dataset.liked = String(liked);
  button.classList.toggle('is-liked', liked);
  button.setAttribute('aria-pressed', liked ? 'true' : 'false');
  button.closest('[data-photo]')?.classList.toggle('is-favorited', liked);
  if (count !== null) counter.textContent = String(count);
}

async function toggleFavorite(button: HTMLElement): Promise<void> {
  const { id } = button.dataset;
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  const counter = button.querySelector<HTMLElement>('[data-photo-likes]');
  if (!id || !token || !counter || button.dataset.pending) return;

  // Начальное состояние приходит с сервера в data-liked (и дублируется в aria-pressed):
  // без него уже поставленный лайк отправлял бы повторный add и не снимался.
  const liked = (button.dataset.liked ?? button.getAttribute?.('aria-pressed')) === 'true';
  button.dataset.pending = 'true';
  try {
    const body = new FormData();
    body.append('id', id);

    const response = await fetch(liked ? REMOVE_URL : ADD_URL, {
      method: 'POST',
      body,
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
    });

    // Расхождение состояний с сервером лечим синхронизацией, а не ошибкой:
    // 409 — лайк уже стоит, 404 — снимать нечего.
    if (response.status === 409) {
      applyState(button, counter, true, null);
      return;
    }
    if (response.status === 404) {
      applyState(button, counter, false, null);
      return;
    }
    if (!response.ok) throw new Error(`Favorite request failed: ${response.status}`);

    const { count } = await response.json() as { count: number };
    applyState(button, counter, !liked, count);
  } catch (error) {
    console.error('Error updating favorites:', error);
  } finally {
    delete button.dataset.pending;
  }
}

document.addEventListener('click', (event) => {
  const button = (event.target as Element).closest?.<HTMLElement>('[data-photo-like]');
  if (button) return toggleFavorite(button);
});
