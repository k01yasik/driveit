const initAdminMenu = (): void => {
    const toggle = document.querySelector<HTMLButtonElement>('.admin-menu-toggle');
    if (!toggle) {
        return;
    }

    toggle.addEventListener('click', () => {
        const open = document.body.classList.toggle('admin-nav-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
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

const initAdmin = (): void => {
    initAdminMenu();
    initAdminTables();
    initAdminMenus();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdmin);
} else {
    initAdmin();
}
