const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function setup() {
    const documentHandlers = {};
    const windowHandlers = {};

    const panel = {
        open: false,
        popover: null,
        style: {},
        classList: { added: [], removed: [], add(name) { this.added.push(name); }, remove(name) { this.removed.push(name); } },
        showCalls: 0,
        hideCalls: 0,
        setAttribute(name, value) { if (name === 'popover') this.popover = value; },
        getAttribute(name) { return name === 'popover' ? this.popover : null; },
        showPopover() { this.open = true; this.showCalls += 1; },
        hidePopover() { this.open = false; this.hideCalls += 1; },
        matches(selector) { return selector === ':popover-open' ? this.open : false; },
        getBoundingClientRect() { return { width: 220, height: 260, top: 0, left: 0, right: 220, bottom: 260 }; },
        closest() { return null; },
    };

    const triggerRect = { top: 600, bottom: 636, left: 900, right: 940, width: 36, height: 36 };
    const summary = {
        getBoundingClientRect() { return triggerRect; },
    };

    const menuHandlers = {};
    const menu = {
        open: false,
        addEventListener(event, handler) { menuHandlers[event] = handler; },
        querySelector(selector) {
            if (selector === 'summary') return summary;
            if (selector === '.admin-menu__panel') return panel;
            return null;
        },
        contains() { return false; },
        closest() { return null; },
    };

    const document = {
        readyState: 'complete',
        documentElement: { clientWidth: 1000, clientHeight: 700 },
        defaultView: { addEventListener(event, handler) { windowHandlers[event] = handler; } },
        querySelector(selector) {
            if (selector === '.admin-menu-toggle') return null;
            return null;
        },
        querySelectorAll(selector) {
            if (selector === 'details.admin-menu') return [menu];
            if (selector === 'details.admin-menu[open]') return menu.open ? [menu] : [];
            return [];
        },
        addEventListener(event, handler) { documentHandlers[event] = handler; },
    };

    const { outputText } = ts.transpileModule(readFileSync('resources/assets/js/admin.ts', 'utf8'), {
        compilerOptions: { target: ts.ScriptTarget.ES2022 },
    });
    vm.runInNewContext(outputText, { document });

    return { menu, menuHandlers, panel, documentHandlers, windowHandlers };
}

test('admin menu panel opens in top layer and is positioned inside the viewport', () => {
    const { menu, menuHandlers, panel } = setup();

    menu.open = true;
    menuHandlers.toggle();

    assert.equal(panel.getAttribute('popover'), 'manual');
    assert.equal(panel.showCalls, 1);
    assert.equal(panel.open, true);
    // Кнопка у нижнего края: панель раскрывается вверх, выровнена по правому краю триггера.
    assert.equal(panel.style.top, '334px');
    assert.equal(panel.style.left, '720px');
});

test('admin menu panel hides popover when the details closes', () => {
    const { menu, menuHandlers, panel } = setup();

    menu.open = true;
    menuHandlers.toggle();
    menu.open = false;
    menuHandlers.toggle();

    assert.equal(panel.hideCalls, 1);
    assert.equal(panel.open, false);
});

test('admin menu closes on scroll, resize and Escape', () => {
    for (const trigger of ['scroll', 'resize', 'keydown']) {
        const { menu, menuHandlers, panel, documentHandlers, windowHandlers } = setup();
        menu.open = true;
        menuHandlers.toggle();

        if (trigger === 'resize') {
            windowHandlers.resize();
        } else if (trigger === 'keydown') {
            documentHandlers.keydown({ key: 'Escape' });
        } else {
            documentHandlers.scroll({});
        }

        assert.equal(menu.open, false, `меню должно закрываться по ${trigger}`);
        assert.equal(panel.hideCalls, 1, `popover должен скрываться по ${trigger}`);
    }
});
