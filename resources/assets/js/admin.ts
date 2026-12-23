const initAdminMenu = (): void => {
    const toggle = document.querySelector<HTMLButtonElement>('.admin-menu-toggle');
    const sidebar = document.querySelector<HTMLElement>('#admin-sidebar');
    const backdrop = document.querySelector<HTMLElement>('.admin-nav-backdrop');
    const main = document.querySelector<HTMLElement>('#admin-content');
    if (!toggle || !sidebar || !backdrop || !main) return;

    const mobile = window.matchMedia('(max-width: 1023px)');
    const setOpen = (open: boolean): void => {
        document.body.classList.toggle('admin-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Закрыть меню разделов' : 'Открыть меню разделов');
        main.inert = open;
        sidebar.inert = mobile.matches && !open;
        if (open) {
            sidebar.querySelector<HTMLElement>('[aria-current="page"], a.is-active')?.focus();
        } else if (mobile.matches) {
            toggle.focus({ preventScroll: true });
        }
    };

    sidebar.inert = mobile.matches;
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    backdrop.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') setOpen(false);
    });
    mobile.addEventListener('change', () => setOpen(false));
};

const initAdminTables = (): void => {
    document.querySelectorAll<HTMLInputElement>('[data-admin-check-all]').forEach((master) => {
        const table = master.closest('table');
        if (!table) {
            return;
        }

        const boxes = Array.from(
            table.querySelectorAll<HTMLInputElement>('tbody input[type="checkbox"][data-admin-row-check]')
        );
        const scope = table.closest('.admin-card') ?? document;
        const bulk = scope.querySelector<HTMLElement>('[data-admin-bulk]');
        const counter = scope.querySelector<HTMLElement>('[data-admin-count]');

        const sync = (): void => {
            const checked = boxes.filter((box) => box.checked).length;
            master.checked = boxes.length > 0 && checked === boxes.length;
            master.indeterminate = checked > 0 && checked < boxes.length;
            if (bulk) {
                bulk.hidden = checked === 0;
            }
            if (counter) {
                counter.textContent = String(checked);
            }
        };

        master.addEventListener('change', () => {
            boxes.forEach((box) => {
                box.checked = master.checked;
            });
            sync();
        });
        boxes.forEach((box) => box.addEventListener('change', sync));
        sync();
    });
};

const initAdminMenus = (): void => {
    document.querySelectorAll<HTMLDetailsElement>('details.admin-menu').forEach((menu) => {
        menu.addEventListener('toggle', () => {
            if (!menu.open) {
                return;
            }
            document.querySelectorAll<HTMLDetailsElement>('details.admin-menu[open]').forEach((other) => {
                if (other !== menu) {
                    other.open = false;
                }
            });
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target as HTMLElement;
        document.querySelectorAll<HTMLDetailsElement>('details.admin-menu[open]').forEach((menu) => {
            if (!menu.contains(target)) {
                menu.open = false;
            }
        });
    });
};

const initAdminMediaUpload = (): void => {
    const input = document.querySelector<HTMLInputElement>('.admin-media #media-file');
    const fileName = document.querySelector('#media-file-name');
    if (!input || !fileName) return;

    const emptyText = fileName.textContent;
    const sync = (): void => {
        fileName.textContent = input.files?.[0]?.name ?? emptyText;
    };

    input.addEventListener('change', sync);
    sync();
};

const initAdminMediaPreview = (): void => {
    const dialog = document.querySelector<HTMLDialogElement>('.admin-media__viewer');
    const image = dialog?.querySelector('img');
    const caption = dialog?.querySelector('#media-viewer-name');
    if (!dialog || !image || !caption) return;

    document.querySelectorAll<HTMLAnchorElement>('[data-media-preview]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            image.src = link.href;
            image.alt = link.dataset.name ?? '';
            caption.textContent = image.alt;
            dialog.showModal();
        });
    });
    dialog.addEventListener('click', event => {
        const bounds = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
    });
    dialog.addEventListener('close', () => image.removeAttribute('src'));
};

const initAdmin = (): void => {
    initAdminMenu();
    initAdminTables();
    initAdminMenus();
    initAdminMediaUpload();
    initAdminMediaPreview();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdmin);
} else {
    initAdmin();
}
