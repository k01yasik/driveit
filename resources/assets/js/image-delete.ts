const DELETE_IMAGE_URL = '/user/image/delete';

document.addEventListener('click', (event) => {
  const button = (event.target as Element).closest?.<HTMLElement>('[data-photo-delete]');
  if (!button) return;
  return deletePhoto(button);
});

async function deletePhoto(button: HTMLElement): Promise<void> {
  const { id, album } = button.dataset;
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  if (!id || !album || !token || button.dataset.pending) return;

  const photo = button.closest<HTMLElement>('[data-photo]');
  button.dataset.pending = 'true';
  try {
    const params = new URLSearchParams({ album, id });
    const response = await fetch(`${DELETE_IMAGE_URL}?${params}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
    });
    if (!response.ok) throw new Error(`Image delete failed: ${response.status}`);

    photo?.remove();
    const grid = document.querySelector<HTMLElement>('[data-album-grid]');
    const remaining = grid?.querySelectorAll('[data-photo]').length ?? 0;
    const count = document.querySelector<HTMLElement>('[data-album-count]');
    if (count) count.textContent = `${remaining} фото`;
    if (remaining === 0) {
      const empty = document.querySelector<HTMLElement>('[data-album-empty]');
      if (empty) empty.hidden = false;
    }
  } catch (error) {
    console.error('Image delete failed:', error);
  } finally {
    delete button.dataset.pending;
  }
}
