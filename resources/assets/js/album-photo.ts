export interface UploadedPhoto {
  id: number;
  name: string;
  url: string;
  url_thumbnail: string | null;
  favorites_count?: number;
  is_favorited?: boolean;
}

export interface PhotoMarkupOptions {
  albumId: number | string;
  coverUrl: string;
}

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

const ICON_IMAGE = '<svg class="rd-icon rd-icon--image" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.8" cy="8.8" r="1.8"/><path d="m21 15-3.2-3.2a2 2 0 0 0-2.8 0L6 21"/></svg>';
const ICON_X = '<svg class="rd-icon rd-icon--x" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12"/><path d="M18 6 6 18"/></svg>';
const ICON_HEART = '<svg class="rd-icon rd-icon--heart" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.3 4.3 12.6a4.8 4.8 0 0 1 6.8-6.8l.9.9.9-.9a4.8 4.8 0 0 1 6.8 6.8z"/></svg>';

/** Разметка плитки фото для фото, загруженных без перезагрузки страницы (владелец альбома). */
export function photoMarkup(photo: UploadedPhoto, options: PhotoMarkupOptions): string {
  const id = escapeHtml(String(photo.id));
  const thumb = escapeHtml(photo.url_thumbnail || photo.url);
  const url = escapeHtml(photo.url);
  const name = escapeHtml(photo.name);
  const likes = Number(photo.favorites_count ?? 0);

  return `
    <figure class="rd-photo" data-photo data-photo-id="${id}" data-url="${url}" data-thumb="${thumb}">
      <button type="button" class="rd-photo__open" data-photo-open aria-label="Открыть фото «${name}»">
        <img class="rd-photo__img" src="${thumb}" alt="${name}" loading="lazy">
      </button>
      <div class="rd-photo__tools">
        <button type="button" class="rd-photo__tool" title="Удалить фото" aria-label="Удалить фото" data-photo-delete data-id="${id}" data-album="${escapeHtml(String(options.albumId))}">${ICON_X}</button>
        <button type="button" class="rd-photo__tool" title="Сделать обложкой" aria-label="Сделать обложкой" data-photo-cover data-image-id="${id}" data-cover-url="${escapeHtml(options.coverUrl)}">${ICON_IMAGE}</button>
      </div>
      <figcaption class="rd-photo__footer">
        <button type="button" class="rd-photo__like" data-photo-like data-id="${id}" aria-pressed="false" data-liked="false" title="Нравится">${ICON_HEART}<span data-photo-likes>${likes}</span></button>
      </figcaption>
    </figure>
  `;
}
