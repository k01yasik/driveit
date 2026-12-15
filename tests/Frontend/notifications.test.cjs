const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadBell() {
    const file = path.resolve(__dirname, '../../resources/assets/js/notification-bell.ts');
    const { outputText } = ts.transpileModule(readFileSync(file, 'utf8'), {
        compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.CommonJS },
        fileName: file,
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, console }, { filename: file });

    return exports;
}

/**
 * Мини-DOM под контракт модуля: узел умеет insertAdjacentHTML/querySelector(All)/remove,
 * а querySelectorAll отдаёт снимок списка — как настоящий NodeList.
 */
function createNode(markup = '') {
    const node = {
        markup,
        className: (markup.match(/class="([^"]*)"/) ?? ['', ''])[1],
        children: [],
        parent: null,
        insertAdjacentHTML(position, html) {
            const created = parseMarkup(html);
            created.forEach((child) => { child.parent = node; });
            if (position === 'afterbegin') node.children.unshift(...created);
            else node.children.push(...created);
            node.markup += html;
        },
        querySelectorAll(selector) {
            if (selector === '.rd-notifications__item') {
                return node.children.filter((child) => child.className.includes('rd-notifications__item'));
            }
            if (selector.startsWith('[data-notification-id=')) {
                const needle = selector.slice(1, -1);
                return node.children.filter((child) => child.markup.includes(needle));
            }
            return [];
        },
        querySelector(selector) {
            return node.querySelectorAll(selector)[0] ?? null;
        },
        remove() {
            if (!node.parent) return;
            const index = node.parent.children.indexOf(node);
            if (index >= 0) node.parent.children.splice(index, 1);
        },
    };

    return node;
}

/** Разбирает шаблон модуля на «элементы» верхнего уровня. */
function parseMarkup(html) {
    const items = [...html.matchAll(/<li[^>]*>[\s\S]*?<\/li>/g)].map((match) => match[0]);
    if (items.length > 0) return items.map((part) => createNode(part));

    return [...html.matchAll(/<(?:span|div)[^>]*>[\s\S]*?<\/(?:span|div)>/g)].map((match) => createNode(match[0]));
}

/** Шапка: иконки берутся из уже отрисованной иконки (assets-каталог), меню — список. */
function headerHarness(existingItems = 0) {
    const list = createNode();
    for (let index = 0; index < existingItems; index += 1) {
        const item = createNode(`<li class="rd-notifications__item" data-notification-id="old-${index}">старое</li>`);
        item.parent = list;
        list.children.push(item);
    }

    const toggle = createNode();
    const dot = createNode();
    const bell = {
        querySelector(selector) {
            if (selector === '.rd-notifications__dot') return bell.dotMarkup ? dot : null;
            if (selector === '.rd-toggle__active' || selector === 'summary') return toggle;
            return null;
        },
        dotMarkup: '',
    };
    toggle.insertAdjacentHTML = (position, html) => {
        bell.dotMarkup += html;
        createNode(html).children = [];
        const parsed = parseMarkup(html);
        parsed.forEach((child) => { child.parent = toggle; });
        toggle.children.push(...parsed);
    };

    const header = {
        querySelector(selector) {
            if (selector === '.rd-header-icon img') return { getAttribute: () => '/images/rd/navigation/bell.svg' };
            if (selector === '.rd-notifications') return bell;
            if (selector === '.rd-notifications__panel .rd-header__list') return list;
            return null;
        },
    };

    return { header, list, toggle, bell };
}

test('the first live notification creates the dot in the bell and does not duplicate it', () => {
    const bell = loadBell();
    const harness = headerHarness();

    bell.showNotificationDot(harness.header);
    const afterFirst = harness.bell.dotMarkup;
    assert.match(afterFirst, /rd-notifications__dot/);
    assert.match(afterFirst, /rd-unread-live/);

    bell.showNotificationDot(harness.header);
    assert.equal(harness.bell.dotMarkup, afterFirst, 'повторный вызов ничего не добавляет');
    assert.equal(harness.toggle.children.length, 2);
});

test('a live notification is inserted first, keeps both icon variants and marks it unread', () => {
    const bell = loadBell();
    const harness = headerHarness(2);

    assert.equal(bell.prependNotification(harness.header, {
        id: 'n-1',
        title: 'Новое сообщение',
        body: 'текст',
        url: '/user/driver/messages/olga',
        notification_url: '/user/driver/notifications/n-1',
        icon: 'message',
    }, new Date('2026-12-14T20:00:00Z')), true);

    const item = harness.list.children[0];
    assert.equal(harness.list.children.length, 3);
    assert.match(item.markup, /class="rd-notifications__item" data-rd-unread data-notification-id="n-1"/);
    // строка ведёт на страницу уведомления, а не на объект из url
    assert.match(item.markup, /href="\/user\/driver\/notifications\/n-1"/);
    assert.doesNotMatch(item.markup, /messages\/olga/);
    assert.match(item.markup, /desktop-envelope\.svg/);
    assert.match(item.markup, /<source media="\(max-width: 980px\)" srcset="\/images\/rd\/navigation\/mobile-envelope\.svg">/);
    assert.match(item.markup, /datetime="2026-12-14T20:00:00\.000Z"/);
    assert.match(item.markup, /только что/);
});

test('the menu keeps five entries and skips a notification that is already there', () => {
    const bell = loadBell();
    const harness = headerHarness(5);

    assert.equal(bell.prependNotification(harness.header, { id: 'n-9', title: 'Оценка записи', url: '/posts/x', notification_url: '/user/driver/notifications/n-9', icon: 'rating' }), true);
    assert.equal(harness.list.children.length, 5);
    assert.equal(harness.list.children[0].markup.includes('n-9'), true);
    // самая старая запись уехала из меню
    assert.equal(harness.list.children.some((child) => child.markup.includes('old-4')), false);

    assert.equal(bell.prependNotification(harness.header, { id: 'n-9', title: 'Оценка записи', url: '/posts/x', icon: 'rating' }), false);
    assert.equal(harness.list.children.length, 5);
});

test('the header of the menu escapes the payload and falls back to the comment icon', () => {
    const bell = loadBell();
    const harness = headerHarness();

    bell.prependNotification(harness.header, { id: 'n-x', title: '<img src=x onerror=alert(1)>', url: null, notification_url: null, icon: 'unknown-type' });

    const markup = harness.list.children[0].markup;
    assert.doesNotMatch(markup, /<img src=x/);
    assert.match(markup, /&lt;img src=x/);
    assert.match(markup, /<div class="rd-notifications__row">/);
    assert.match(markup, /desktop-comment\.svg/);
});

test('the handler shows the dot and inserts the row in one go', () => {
    const bell = loadBell();
    const harness = headerHarness();

    bell.handleNotification(harness.header, {
        id: 'n-2',
        title: 'Заявка в друзья',
        url: '/user/driver/requests',
        notification_url: '/user/driver/notifications/n-2',
        icon: 'friend',
    });

    assert.match(harness.bell.dotMarkup, /rd-notifications__dot/);
    assert.equal(harness.list.children.length, 1);
    assert.match(harness.list.children[0].markup, /profile\.svg/);
    assert.match(harness.list.children[0].markup, /href="\/user\/driver\/notifications\/n-2"/);
    assert.doesNotMatch(harness.list.children[0].markup, /href="\/user\/driver\/requests"/);
});

test('a live row without the notification page stays unclickable instead of linking to the object', () => {
    const bell = loadBell();
    const harness = headerHarness();

    bell.prependNotification(harness.header, {
        id: 'n-3', title: 'Оценка записи', url: '/posts/x', notification_url: null, icon: 'rating',
    });

    const markup = harness.list.children[0].markup;
    assert.match(markup, /<div class="rd-notifications__row">/);
    assert.doesNotMatch(markup, /href=/);
});
