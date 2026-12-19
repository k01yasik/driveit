export function shareStatusText(success: boolean): string {
  return success ? 'Ссылка скопирована' : 'Не удалось скопировать ссылку';
}

export async function copyText(text: string): Promise<boolean> {
  try {
    const clipboard = typeof navigator !== 'undefined' ? navigator.clipboard : undefined;
    if (clipboard?.writeText) {
      await clipboard.writeText(text);
      return true;
    }
  } catch {
    // доступ к буферу запрещён — пробуем запасной способ ниже
  }

  try {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.append(area);
    area.select();
    const ok = document.execCommand?.('copy') ?? false;
    area.remove();
    return ok;
  } catch {
    return false;
  }
}

class PostShare {
  public static init(): void {
    document.addEventListener('click', (event) => {
      const button = (event.target as Element | null)?.closest?.('[data-share-copy]') as HTMLElement | null;
      if (button) void PostShare.copy(button);
    });
  }

  private static async copy(button: HTMLElement): Promise<void> {
    const url = button.dataset.shareUrl || window.location.href;
    const ok = await copyText(url);
    const status = button.closest('[data-share]')?.querySelector<HTMLElement>('[data-share-status]');
    if (!status) return;

    status.textContent = shareStatusText(ok);
    window.setTimeout(() => {
      if (status.textContent === shareStatusText(ok)) status.textContent = '';
    }, 2500);
  }
}

if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
  document.addEventListener('DOMContentLoaded', () => PostShare.init());
}
