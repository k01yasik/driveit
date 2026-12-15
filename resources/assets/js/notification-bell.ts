/**
 * Живое обновление колокольчика: уведомления приходят по Reverb в приватный канал
 * user.{id} (см. resources/assets/js/channel.ts). Модуль намеренно без DOM-слушателей:
 * функции принимают элементы и полезную нагрузку, поэтому их проверяет
 * tests/Frontend/notifications.test.cjs.
 */

export interface NotificationPayload {
  id?: string;
  title?: string | null;
  body?: string | null;
  url?: string | null;
  /** Страница уведомления: по ней открывается полный текст и ставится «прочитано». */
  notification_url?: string | null;
  icon?: string | null;
}

/** Столько же записей показывает меню после серверного рендера (NotificationService::MENU_LIMIT). */
const MENU_LIMIT = 5;

/** Иконки меню — картинки в images/rd/navigation, как в components/rd/notification-icon. */
const ICONS: Record<string, [string, string | null]> = {
  comment: ['desktop-comment', 'mobile-comment'],
  reply: ['desktop-reply', 'mobile-reply'],
  rating: ['desktop-heart', 'mobile-heart'],
  maintenance: ['desktop-calendar', 'mobile-calendar'],
  message: ['desktop-envelope', 'mobile-envelope'],
  friend: ['profile', null],
};

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

/** Каталог иконок берём у уже отрисованной иконки шапки, чтобы не дублировать asset(). */
function iconBase(header: HTMLElement): string {
  const source = header.querySelector<HTMLImageElement>('.rd-header-icon img')?.getAttribute('src');
  if (!source) return '/images/rd/navigation/';

  return source.slice(0, source.lastIndexOf('/') + 1);
}

function iconMarkup(header: HTMLElement, icon: string | null): string {
  const [name, mobile] = ICONS[icon ?? ''] ?? ICONS.comment;
  const base = iconBase(header);
  const image = `<img src="${base}${name}.svg" alt="">`;

  if (!mobile) {
    return `<span class="rd-header-icon rd-header-icon--${name}" aria-hidden="true">${image}</span>`;
  }

  return `<span class="rd-header-icon rd-header-icon--${name}" aria-hidden="true">`
    + `<picture><source media="(max-width: 980px)" srcset="${base}${mobile}.svg">${image}</picture></span>`;
}

/** Точка над колокольчиком: сервер рисует её только при непрочитанных, поэтому при первом событии создаём сами. */
export function showNotificationDot(header: HTMLElement): void {
  const bell = header.querySelector<HTMLElement>('.rd-notifications');
  if (!bell || bell.querySelector('.rd-notifications__dot')) return;

  const toggle = bell.querySelector('.rd-toggle__active') ?? bell.querySelector('summary');
  if (!toggle) return;

  toggle.insertAdjacentHTML('afterend',
    '<span class="rd-notifications__dot" aria-hidden="true"></span>'
    + '<span class="rd-sr" id="rd-unread-live">Есть непрочитанные уведомления</span>');
}

/**
 * Вставляет уведомление первым в меню, убирая самую старую запись сверх пяти.
 * Повтор того же id (переподключение к каналу) игнорируется.
 */
export function prependNotification(header: HTMLElement, payload: NotificationPayload, now: Date = new Date()): boolean {
  const list = header.querySelector<HTMLElement>('.rd-notifications__panel .rd-header__list');
  if (!list) return false;

  const id = payload.id ?? '';
  if (id !== '' && list.querySelector(`[data-notification-id="${id}"]`)) return false;

  list.querySelector('.rd-notifications__empty')?.remove();

  const title = escapeHtml(payload.title ?? 'Уведомление');
  // Строка меню ведёт на страницу уведомления, а не на объект: url сюда не годится.
  const url = payload.notification_url ?? '';
  const icon = iconMarkup(header, payload.icon ?? null);
  const time = `<time class="rd-notifications__time" datetime="${now.toISOString()}">только что</time>`;
  const raw = icon + `<span>${title}</span>` + time;
  const content = url === ''
    ? `<div class="rd-notifications__row">${raw}</div>`
    : `<a class="rd-notifications__row" href="${escapeHtml(url)}">${raw}</a>`;

  list.insertAdjacentHTML('afterbegin',
    `<li class="rd-notifications__item" data-rd-unread${id === '' ? '' : ` data-notification-id="${escapeHtml(id)}"`}>`
    + content + '</li>');

  const items = list.querySelectorAll('.rd-notifications__item');
  for (let index = MENU_LIMIT; index < items.length; index += 1) {
    items[index].remove();
  }

  return true;
}

/** Обработчик события Reverb: точка + новая строка в меню. */
export function handleNotification(header: HTMLElement, payload: NotificationPayload, now: Date = new Date()): void {
  showNotificationDot(header);
  prependNotification(header, payload, now);
}
