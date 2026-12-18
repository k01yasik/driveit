interface LightboxPhoto {
  url: string;
  alt: string;
}

export function lightboxCounter(index: number, total: number): string {
  return `${index + 1} / ${total}`;
}

export function lightboxStep(index: number, delta: number, total: number): number {
  if (total <= 0) return 0;

  return Math.min(Math.max(index + delta, 0), total - 1);
}

function photoFrom(photo: HTMLElement): LightboxPhoto {
  const img = photo.querySelector<HTMLImageElement>('.rd-photo__img');

  return {
    url: photo.dataset.url || img?.currentSrc || img?.src || '',
    alt: img?.alt || '',
  };
}

function openLightbox(photos: HTMLElement[], start: number): void {
  const items = photos.map(photoFrom);
  const dialog = document.createElement('dialog');
  dialog.className = 'rd-lightbox';
  dialog.setAttribute('aria-label', 'Просмотр фото');

  const close = document.createElement('button');
  close.type = 'button';
  close.className = 'rd-lightbox__close';
  close.textContent = '×';
  close.setAttribute('aria-label', 'Закрыть фото');

  const prev = document.createElement('button');
  prev.type = 'button';
  prev.className = 'rd-lightbox__nav rd-lightbox__nav--prev';
  prev.textContent = '‹';
  prev.setAttribute('aria-label', 'Предыдущее фото');

  const next = document.createElement('button');
  next.type = 'button';
  next.className = 'rd-lightbox__nav rd-lightbox__nav--next';
  next.textContent = '›';
  next.setAttribute('aria-label', 'Следующее фото');

  const image = document.createElement('img');
  image.className = 'rd-lightbox__img';
  image.alt = '';

  const counter = document.createElement('span');
  counter.className = 'rd-lightbox__counter';

  let index = Math.min(Math.max(start, 0), items.length - 1);

  const render = (): void => {
    const item = items[index];
    image.src = item.url;
    image.alt = item.alt;
    counter.textContent = lightboxCounter(index, items.length);
    prev.disabled = index === 0;
    next.disabled = index === items.length - 1;
  };
  const move = (delta: number): void => {
    index = lightboxStep(index, delta, items.length);
    render();
  };
  let closed = false;
  const closeDialog = (): void => {
    if (closed) return;
    closed = true;
    document.removeEventListener('keydown', onKey);
    if (dialog.open) dialog.close();
    dialog.remove();
  };
  const onKey = (event: KeyboardEvent): void => {
    if (event.key === 'Escape') closeDialog();
    if (event.key === 'ArrowLeft') move(-1);
    if (event.key === 'ArrowRight') move(1);
  };

  close.addEventListener('click', closeDialog);
  prev.addEventListener('click', () => move(-1));
  next.addEventListener('click', () => move(1));
  dialog.addEventListener('click', (event: MouseEvent) => {
    if (event.target === dialog) closeDialog();
  });
  dialog.addEventListener('close', closeDialog);

  render();
  document.addEventListener('keydown', onKey);
  dialog.append(close, prev, image, next, counter);
  document.body.append(dialog);
  dialog.showModal();
}

document.addEventListener('click', (event) => {
  const target = event.target as Element;
  const opener = target.closest?.('[data-photo-open]');
  const photo = target.closest?.('[data-photo]') as HTMLElement | null;
  if (!opener || !photo || document.querySelector('.rd-lightbox')) return;

  const photos = Array.from(document.querySelectorAll<HTMLElement>('[data-photo]'));
  const start = photos.indexOf(photo);
  openLightbox(photos, start >= 0 ? start : 0);
});
