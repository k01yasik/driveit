const ADD_URL = '/user/favorite/add';
const REMOVE_URL = '/user/favorite/remove';

async function toggleFavorite(button: HTMLElement): Promise<void> {
  const { id } = button.dataset;
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  const counter = button.querySelector<HTMLElement>('[data-photo-likes]');
  if (!id || !token || !counter || button.dataset.pending) return;

  const liked = button.dataset.liked === 'true';
  button.dataset.pending = 'true';
  try {
    const body = new FormData();
    body.append('id', id);

    const response = await fetch(liked ? REMOVE_URL : ADD_URL, {
      method: 'POST',
      body,
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
    });
    if (!response.ok) throw new Error(`Favorite request failed: ${response.status}`);

    const { count } = await response.json() as { count: number };
    const next = !liked;
    button.dataset.liked = String(next);
    button.classList.toggle('is-liked', next);
    button.setAttribute('aria-pressed', next ? 'true' : 'false');
    button.closest('[data-photo]')?.classList.toggle('is-favorited', next);
    counter.textContent = String(count);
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
