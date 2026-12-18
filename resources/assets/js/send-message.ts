import { appendChatMessage } from './chat-message';

interface MessageResponse {
  url: string;
  avatar: string | null;
  username: string;
  time: string;
  text: string;
}

const ERROR_TEXT = 'Не удалось отправить сообщение. Попробуйте ещё раз.';

/** Текст из поля ввода → безопасный HTML: теги экранируются, переносы строк становятся <br>. */
export function messageToHtml(text: string): string {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
    .replace(/\r?\n/g, '<br>');
}

class ChatMessenger {
  private sending = false;

  constructor(
    private readonly conversation: HTMLElement,
    private readonly form: HTMLFormElement,
    private readonly input: HTMLTextAreaElement,
    private readonly button: HTMLButtonElement | null,
    private readonly error: HTMLElement | null,
  ) {
  }

  public bind(): void {
    this.form.addEventListener('submit', (event: Event) => {
      event.preventDefault();
      void this.send();
    });
    this.input.addEventListener('keydown', (event: KeyboardEvent) => {
      if (!event.ctrlKey || event.key !== 'Enter') return;
      event.preventDefault();
      void this.send();
    });

    if (typeof this.conversation.scrollHeight === 'number') {
      this.conversation.scrollTop = this.conversation.scrollHeight;
    }
  }

  private async send(): Promise<void> {
    if (this.sending) return;
    const text = this.input.value.trim();
    const url = this.conversation.dataset.messageUrl;
    const friendId = this.conversation.dataset.friend;
    if (text === '' || !url || !friendId) return;

    this.sending = true;
    if (this.button) this.button.disabled = true;
    this.setError(null);

    try {
      const result = await sendMessage(url, friendId, messageToHtml(text));
      if (this.input.value.trim() === text) this.input.value = '';

      appendChatMessage(this.conversation, {
        profileUrl: result.url,
        avatar: result.avatar,
        username: result.username,
        time: result.time,
        sanitizedText: result.text,
      });
      this.conversation.querySelector('.welcome-chat')?.remove();
    } catch (error) {
      console.error('Message sending failed:', error);
      this.setError(ERROR_TEXT);
    } finally {
      this.sending = false;
      if (this.button) this.button.disabled = false;
    }
  }

  private setError(text: string | null): void {
    if (!this.error) return;
    this.error.hidden = text === null;
    this.error.textContent = text ?? '';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const conversation = document.querySelector<HTMLElement>('[data-message-url]');
  const form = document.querySelector<HTMLFormElement>('[data-message-form]');
  const input = form?.querySelector<HTMLTextAreaElement>('[data-message-input]');
  const button = form?.querySelector<HTMLButtonElement>('[data-message-send]') ?? null;
  const error = document.querySelector<HTMLElement>('[data-message-error]');
  if (!conversation || !form || !input) return;

  new ChatMessenger(conversation, form, input, button, error).bind();
});

async function sendMessage(url: string, friendId: string, message: string): Promise<MessageResponse> {
  const body = new FormData();
  body.append('friend_id', friendId);
  body.append('message', message);

  const headers = new Headers();
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  if (token) headers.set('X-CSRF-TOKEN', token);

  const response = await fetch(url, { method: 'POST', body, headers });
  if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

  return response.json();
}
