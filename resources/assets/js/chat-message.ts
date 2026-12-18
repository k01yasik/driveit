import { escape } from 'lodash';

export interface ChatMessage {
  id?: number;
  profileUrl: string;
  avatar: string | null;
  username: string;
  time: string;
  sanitizedText: string;
}

/**
 * Добавляет сообщение в переписку пузырём: входящие (с id) — слева с аватаром,
 * только что отправленные (без id) — справа. Прокручивает чат вниз.
 */
export function appendChatMessage(conversation: Element, message: ChatMessage): void {
  const own = message.id === undefined;
  const profileUrl = escape(message.profileUrl);
  const idAttribute = own ? '' : ` data-message-id="${message.id}"`;
  const avatar = own
    ? ''
    : `<span class="rd-bubble__avatar"><a href="${profileUrl}" tabindex="-1" aria-hidden="true">`
      + `<img src="${escape(message.avatar ?? '')}" alt=""></a></span>`;

  conversation.insertAdjacentHTML('beforeend', `
    <article class="rd-bubble ${own ? 'rd-bubble--own' : 'rd-bubble--friend'}"${idAttribute}>
      ${avatar}
      <div class="rd-bubble__body">
        <div class="rd-bubble__text">${message.sanitizedText}</div>
        <time class="rd-bubble__time">${escape(message.time)}</time>
      </div>
    </article>
  `);

  const element = conversation as HTMLElement;
  if (typeof element.scrollHeight === 'number') {
    element.scrollTop = element.scrollHeight;
  }
}
