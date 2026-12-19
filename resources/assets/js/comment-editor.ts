export interface CommentCommand {
  command: string;
  value?: string;
}

export function commentCommand(action: string, linkUrl = ''): CommentCommand | null {
  switch (action) {
    case 'bold':
      return { command: 'bold' };
    case 'italic':
      return { command: 'italic' };
    case 'quote':
      return { command: 'formatBlock', value: 'blockquote' };
    case 'ul':
      return { command: 'insertUnorderedList' };
    case 'ol':
      return { command: 'insertOrderedList' };
    case 'link': {
      const url = linkUrl.trim();
      if (!url || !/^(https?:\/\/|mailto:|\/)/i.test(url)) return null;
      return { command: 'createLink', value: url };
    }
    default:
      return null;
  }
}

class CommentEditor {
  private editor: HTMLElement | null = null;
  private fileInput: HTMLInputElement | null = null;

  public init(): void {
    const form = document.querySelector('.rd-comment-form');
    const editor = form?.querySelector<HTMLElement>('.rd-comment-form__editor');
    if (!form || !editor) return;

    this.editor = editor;
    this.fileInput = form.querySelector<HTMLInputElement>('#rd-comment-image');
    form.addEventListener('mousedown', (event) => {
      if ((event.target as Element | null)?.closest?.('[data-comment-command]')) event.preventDefault();
    });
    form.addEventListener('click', (event) => this.onClick(event));
    this.fileInput?.addEventListener('change', () => void this.uploadImage());
  }

  private onClick(event: Event): void {
    const button = (event.target as Element | null)?.closest?.('[data-comment-command]') as HTMLElement | null;
    if (!button || !this.editor) return;

    event.preventDefault();
    const action = button.dataset.commentCommand ?? '';
    if (action === 'image') {
      this.fileInput?.click();
      return;
    }

    const link = action === 'link' ? (window.prompt('Адрес ссылки', 'https://') ?? '') : '';
    const command = commentCommand(action, link);
    if (!command) return;

    this.editor.focus();
    document.execCommand(command.command, false, command.value);
  }

  private async uploadImage(): Promise<void> {
    const file = this.fileInput?.files?.[0];
    if (!file || !this.editor) return;

    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    if (!token) return;

    const body = new FormData();
    body.append('upload_image_form_input', file);
    body.append('type', 'comment');

    if (this.fileInput) this.fileInput.disabled = true;
    try {
      const response = await fetch('/user/image/upload', {
        method: 'POST',
        body,
        headers: { 'X-CSRF-TOKEN': token },
      });
      if (!response.ok) throw new Error(`Upload failed: ${response.status}`);
      const { url } = await response.json() as { url: string };
      this.editor.focus();
      document.execCommand('insertImage', false, url);
    } catch (error) {
      console.error('Comment image upload failed:', error);
    } finally {
      if (this.fileInput) {
        this.fileInput.disabled = false;
        this.fileInput.value = '';
      }
    }
  }
}

if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
  document.addEventListener('DOMContentLoaded', () => new CommentEditor().init());
}
