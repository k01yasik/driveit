import { photoMarkup, type UploadedPhoto } from './album-photo';

const ERROR_TEXT = 'Не удалось загрузить фото. Проверьте формат (JPEG/PNG) и размер до 5 МБ.';

interface AlbumUploadElements {
  root: HTMLElement;
  input: HTMLInputElement;
  progress: HTMLProgressElement | null;
  error: HTMLElement | null;
  grid: HTMLElement | null;
  empty: HTMLElement | null;
  count: HTMLElement | null;
}

export class AlbumUploader {
  private busy = false;

  constructor(private readonly elements: AlbumUploadElements) {}

  public bind(): void {
    const { root, input } = this.elements;

    root.addEventListener('dragover', (event) => {
      event.preventDefault();
      root.classList.add('is-dragover');
    });
    root.addEventListener('dragleave', () => root.classList.remove('is-dragover'));
    root.addEventListener('drop', (event) => {
      event.preventDefault();
      root.classList.remove('is-dragover');
      const files = (event as DragEvent).dataTransfer?.files;
      if (files && files.length > 0) return this.upload(files);
    });
    input.addEventListener('change', () => {
      const files = input.files;
      if (!files || files.length === 0) return;
      return this.upload(files);
    });
  }

  public async upload(files: FileList | File[]): Promise<void> {
    const { root, input, progress, error, grid, empty, count } = this.elements;
    if (this.busy) return;
    const url = root.dataset.uploadUrl;
    if (!url || !grid) return;
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

    this.busy = true;
    this.showError(null);
    if (progress) progress.hidden = false;
    input.disabled = true;

    try {
      const body = new FormData();
      body.append('album_name', root.dataset.albumName ?? '');
      Array.from(files).forEach((file) => body.append('images_upload[]', file));

      const headers: Record<string, string> = { Accept: 'application/json' };
      if (token) headers['X-CSRF-TOKEN'] = token;

      const response = await fetch(url, { method: 'POST', body, headers });
      if (!response.ok) throw new Error(`Upload failed: ${response.status}`);

      const { images } = await response.json() as { images: UploadedPhoto[] };
      const markupOptions = {
        albumId: root.dataset.albumId ?? '',
        coverUrl: root.dataset.coverUrl ?? '',
      };
      images.forEach((image) => grid.insertAdjacentHTML('beforeend', photoMarkup(image, markupOptions)));

      if (images.length > 0 && empty) empty.hidden = true;
      if (count) count.textContent = `${grid.querySelectorAll('[data-photo]').length} фото`;
    } catch (uploadError) {
      console.error('Album upload failed:', uploadError);
      this.showError(ERROR_TEXT);
    } finally {
      if (progress) progress.hidden = true;
      input.disabled = false;
      input.value = '';
      this.busy = false;
    }
  }

  private showError(text: string | null): void {
    const { error } = this.elements;
    if (!error) return;
    error.hidden = text === null;
    error.textContent = text ?? '';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector<HTMLElement>('[data-album-upload]');
  if (!root) return;
  const input = root.querySelector<HTMLInputElement>('[data-album-upload-input]');
  if (!input) return;

  new AlbumUploader({
    root,
    input,
    progress: root.querySelector<HTMLProgressElement>('[data-album-upload-progress]'),
    error: root.querySelector<HTMLElement>('[data-album-upload-error]'),
    grid: document.querySelector<HTMLElement>('[data-album-grid]'),
    empty: document.querySelector<HTMLElement>('[data-album-empty]'),
    count: document.querySelector<HTMLElement>('[data-album-count]'),
  }).bind();
});
