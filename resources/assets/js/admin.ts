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

const positionAdminMenuPanel = (panel: HTMLElement, trigger: HTMLElement): void => {
    const gap = 6;
    const margin = 8;
    const viewportWidth = document.documentElement?.clientWidth || window.innerWidth;
    const viewportHeight = document.documentElement?.clientHeight || window.innerHeight;
    const triggerRect = trigger.getBoundingClientRect();

    panel.style.top = '0px';
    panel.style.left = '0px';
    const panelRect = panel.getBoundingClientRect();

    const maxLeft = Math.max(margin, viewportWidth - panelRect.width - margin);
    const left = Math.min(Math.max(triggerRect.right - panelRect.width, margin), maxLeft);

    let top = triggerRect.bottom + gap;
    if (top + panelRect.height > viewportHeight - margin) {
        const above = triggerRect.top - panelRect.height - gap;
        top = above >= margin ? above : Math.max(margin, viewportHeight - panelRect.height - margin);
    }

    panel.style.left = `${Math.round(left)}px`;
    panel.style.top = `${Math.round(top)}px`;
};

const hideAdminMenuPanel = (menu: HTMLDetailsElement): void => {
    const panel = menu.querySelector<HTMLElement>('.admin-menu__panel');
    if (!panel) {
        return;
    }
    if (typeof panel.hidePopover === 'function' && panel.matches(':popover-open')) {
        panel.hidePopover();
    }
    panel.classList.remove('admin-menu__panel--fixed');
};

const closeAdminMenu = (menu: HTMLDetailsElement): void => {
    hideAdminMenuPanel(menu);
    menu.open = false;
};

const closeAllAdminMenus = (): void => {
    document.querySelectorAll<HTMLDetailsElement>('details.admin-menu[open]').forEach(closeAdminMenu);
};

const initAdminMenus = (): void => {
    document.querySelectorAll<HTMLDetailsElement>('details.admin-menu').forEach((menu) => {
        const panel = menu.querySelector<HTMLElement>('.admin-menu__panel');
        const supportsPopover = !!panel && typeof panel.showPopover === 'function';
        if (panel && supportsPopover) {
            panel.setAttribute('popover', 'manual');
        }

        menu.addEventListener('toggle', () => {
            if (!menu.open) {
                hideAdminMenuPanel(menu);
                return;
            }

            document.querySelectorAll<HTMLDetailsElement>('details.admin-menu[open]').forEach((other) => {
                if (other !== menu) {
                    closeAdminMenu(other);
                }
            });

            if (!panel) {
                return;
            }

            if (supportsPopover) {
                if (!panel.matches(':popover-open')) {
                    panel.showPopover();
                }
            } else {
                panel.classList.add('admin-menu__panel--fixed');
            }

            const summary = menu.querySelector<HTMLElement>('summary');
            if (summary) {
                positionAdminMenuPanel(panel, summary);
            }
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target as HTMLElement;
        document.querySelectorAll<HTMLDetailsElement>('details.admin-menu[open]').forEach((menu) => {
            if (!menu.contains(target)) {
                closeAdminMenu(menu);
            }
        });
    });

    document.addEventListener('scroll', closeAllAdminMenus, true);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllAdminMenus();
        }
    });
    document.defaultView?.addEventListener('resize', closeAllAdminMenus);
};

const initAdminMediaUpload = (): void => {
    const input = document.querySelector<HTMLInputElement>('.admin-media #media-file');
    const fileName = document.querySelector('#media-file-name');
    if (!input || !fileName) return;

    const submit = document.querySelector<HTMLButtonElement>('#media-upload-submit');
    const dropZone = document.querySelector<HTMLElement>('[data-media-drop]');

    const emptyText = fileName.textContent;
    const sync = (): void => {
        const file = input.files?.[0];
        fileName.textContent = file?.name ?? emptyText;
        if (submit) {
            submit.disabled = !file;
        }
    };

    input.addEventListener('change', sync);

    if (dropZone) {
        const highlight = (on: boolean): void => {
            dropZone.classList.toggle('admin-media__upload--dragover', on);
        };
        ['dragenter', 'dragover'].forEach(type => {
            dropZone.addEventListener(type, event => {
                event.preventDefault();
                highlight(true);
            });
        });
        ['dragleave', 'drop'].forEach(type => {
            dropZone.addEventListener(type, event => {
                event.preventDefault();
                highlight(false);
            });
        });
        dropZone.addEventListener('drop', event => {
            const files = (event as DragEvent).dataTransfer?.files;
            if (files && files.length > 0) {
                input.files = files;
                sync();
            }
        });
    }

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

const initAdminDirtyForms = (): void => {
    const hint = document.querySelector<HTMLElement>('[data-dirty-hint]');

    document.querySelectorAll<HTMLFormElement>('form[data-dirty-guard]').forEach(form => {
        let dirty = false;

        const setDirty = (on: boolean): void => {
            if (dirty === on) return;
            dirty = on;
            form.classList.toggle('is-dirty', on);
            if (hint) hint.hidden = !on;
        };

        form.addEventListener('input', () => setDirty(true));
        form.addEventListener('change', () => setDirty(true));
        form.addEventListener('submit', () => setDirty(false));

        window.addEventListener('beforeunload', event => {
            if (!dirty) return;
            event.preventDefault();
            event.returnValue = '';
        });
    });
};

const initAdminMediaPicker = (): void => {
    document.querySelectorAll<HTMLElement>('[data-media-picker]').forEach(picker => {
        const select = picker.querySelector<HTMLSelectElement>('[data-media-picker-select]');
        const preview = picker.querySelector<HTMLImageElement>('[data-media-picker-preview]');
        if (!select || !preview) return;

        const sync = (): void => {
            const option = select.options[select.selectedIndex];
            const url = option?.dataset.url ?? '';
            if (url === '') {
                preview.hidden = true;
                preview.removeAttribute('src');
                return;
            }
            preview.src = url;
            preview.hidden = false;
        };

        select.addEventListener('change', sync);
    });
};

const initAdmin = (): void => {
    initAdminMenu();
    initAdminTables();
    initAdminMenus();
    initAdminMediaUpload();
    initAdminMediaPreview();
    initAdminDirtyForms();
    initAdminMediaPicker();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdmin);
} else {
    initAdmin();
}
