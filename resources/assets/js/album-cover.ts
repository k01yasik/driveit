function markCover(imageId: string): void {
  document.querySelectorAll<HTMLElement>('[data-photo]').forEach((photo) => {
    const existing = photo.querySelector<HTMLElement>('[data-photo-cover-badge]');
    if (photo.dataset.photoId === imageId) {
      if (existing) return;
      const badge = document.createElement('span');
      badge.className = 'rd-photo__cover-badge';
      badge.setAttribute('data-photo-cover-badge', '');
      badge.textContent = 'Обложка';
      photo.appendChild(badge);
    } else {
      existing?.remove();
    }
  });
}

async function setCover(button: HTMLElement): Promise<void> {
  const { imageId, coverUrl } = button.dataset;
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  if (!imageId || !coverUrl || !token || button.dataset.pending) return;

  button.dataset.pending = 'true';
  try {
    const body = new FormData();
    body.append('image_id', imageId);
    body.append('_method', 'PATCH');

    const response = await fetch(coverUrl, {
      method: 'POST',
      body,
      headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    });
    if (!response.ok) throw new Error(`Cover request failed: ${response.status}`);

    await response.json();
    markCover(imageId);
  } catch (error) {
    console.error('Album cover update failed:', error);
  } finally {
    delete button.dataset.pending;
  }
}

document.addEventListener('click', (event) => {
  const button = (event.target as Element).closest?.<HTMLElement>('[data-photo-cover]');
  if (button) return setCover(button);
});
