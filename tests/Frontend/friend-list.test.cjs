const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setImmediate } = require('node:timers/promises');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadFriendList(globals = {}) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', 'friend-list.ts');
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
        fileName: filename,
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, FormData: FakeFormData, console, ...globals }, { filename });
    return exports;
}

class FakeFormData {
    constructor(form) {
        this.form = form;
    }
}

function element(extra = {}) {
    return {
        dataset: {},
        children: [],
        attributes: {},
        className: '',
        textContent: '',
        disabled: false,
        removed: false,
        setAttribute(name, value) { this.attributes[name] = value; },
        appendChild(node) { this.children.push(node); },
        remove() { this.removed = true; },
        ...extra,
    };
}

function harness({ list, rows, template = null, pagination = null, fetchImpl, token = 'csrf-token' }) {
    const listeners = new Map();
    const requests = [];
    const counter = { textContent: '3' };
    const rowContainer = element();
    rowContainer.querySelector = selector => (selector === '[data-friend-empty-state]' ? null : null);

    list.querySelector = (selector) => {
        if (selector === '[data-friend-row]') return rows.find(row => !row.removed) ?? null;
        if (selector === '[data-friend-rows]') return rowContainer;
        if (selector === 'template[data-friend-empty]') return template;
        if (selector === '[data-friend-pagination]') return pagination;
        return null;
    };

    loadFriendList({
        document: {
            addEventListener(name, handler) { listeners.set(name, handler); },
            createElement: () => element(),
            querySelector(selector) {
                if (selector === 'meta[name="csrf-token"]') {
                    return token === null ? null : { getAttribute: () => token };
                }
                if (selector === '[data-friend-count="incoming"]') return counter;
                if (selector === '[data-friend-count="friends"]') return counter;
                return null;
            },
        },
        fetch(url, options) {
            requests.push({ url, options });
            return fetchImpl ? fetchImpl(url, options) : Promise.resolve({ ok: true });
        },
    });

    listeners.get('DOMContentLoaded')();

    return {
        rowContainer,
        counter,
        requests,
        submit(event) {
            listeners.get('submit')(event);
        },
    };
}

function makeRow(list) {
    const row = element();
    row.closest = (selector) => {
        if (selector === '[data-friend-row]') return row;
        if (selector === '[data-friend-list]') return list;
        return null;
    };
    row.querySelector = selector => (selector === '[data-friend-error]'
        ? row.children.find(child => 'data-friend-error' in child.attributes) ?? null
        : null);
    row.remove = () => { row.removed = true; };
    return row;
}

function makeForm(row, dataset = {}) {
    const button = { disabled: false };
    const form = element({
        action: '/user/friends/requests',
        dataset: { ...dataset },
        closest: selector => (selector === '[data-friend-action-form]' ? form : row.closest(selector)),
        querySelectorAll: selector => (selector === 'button' ? [button] : []),
    });
    form.button = button;
    return form;
}

test('accepting a request posts the form, removes the row, updates the counter and shows the empty state', async () => {
    const list = element();
    const row = makeRow(list);
    const rows = [row];
    const form = makeForm(row, { countKey: 'incoming' });
    const template = { content: { cloneNode: () => ({ empty: true }) } };
    const pagination = element();
    const env = harness({ list, rows, template, pagination });
    let prevented = false;

    env.submit({ target: form, preventDefault() { prevented = true; } });
    await setImmediate();

    assert.equal(prevented, true);
    assert.equal(env.requests.length, 1);
    assert.equal(env.requests[0].url, '/user/friends/requests');
    assert.equal(env.requests[0].options.method, 'POST');
    assert.equal(env.requests[0].options.body.form, form);
    assert.equal(env.requests[0].options.headers['X-Requested-With'], 'XMLHttpRequest');
    assert.equal(env.requests[0].options.headers['X-CSRF-TOKEN'], 'csrf-token');

    assert.equal(row.removed, true);
    assert.equal(env.counter.textContent, '2');
    assert.equal(env.rowContainer.children.length, 1);
    assert.equal(pagination.removed, true);
    assert.equal(form.dataset.done, 'true');
    assert.equal(form.button.disabled, true);
});

test('a failed action keeps the row, re-enables the button, shows an error and can be retried', async () => {
    const list = element();
    const row = makeRow(list);
    const rows = [row];
    const form = makeForm(row, { countKey: 'incoming' });
    let attempt = 0;
    const env = harness({
        list,
        rows,
        fetchImpl() {
            attempt++;
            return attempt === 1 ? Promise.resolve({ ok: false, status: 500 }) : Promise.resolve({ ok: true });
        },
    });
    const originalConsoleError = console.error;
    console.error = () => {};

    try {
        env.submit({ target: form, preventDefault() {} });
        await setImmediate();

        assert.equal(row.removed, false);
        assert.equal(form.button.disabled, false);
        assert.equal(form.dataset.pending, undefined);
        assert.equal(env.counter.textContent, '3');
        const error = row.children.find(child => 'data-friend-error' in child.attributes);
        assert.ok(error);
        assert.equal(error.textContent, 'Не удалось выполнить действие. Попробуйте ещё раз.');
        assert.equal(error.attributes.role, 'alert');

        env.submit({ target: form, preventDefault() {} });
        await setImmediate();
    } finally {
        console.error = originalConsoleError;
    }

    assert.equal(attempt, 2);
    assert.equal(row.removed, true);
    assert.equal(env.counter.textContent, '2');
});

test('removing a friend decrements the friends counter and keeps the list when other rows remain', async () => {
    const list = element();
    const first = makeRow(list);
    const second = makeRow(list);
    const rows = [first, second];
    const form = makeForm(first, { countKey: 'friends' });
    const env = harness({ list, rows });

    env.submit({ target: form, preventDefault() {} });
    await setImmediate();

    assert.equal(first.removed, true);
    assert.equal(env.counter.textContent, '2');
    assert.equal(env.rowContainer.children.length, 0);
    assert.equal(second.removed, false);
});

test('a double submit of the same form sends only one request', async () => {
    const list = element();
    const row = makeRow(list);
    const form = makeForm(row, { countKey: 'outgoing' });
    let resolve;
    const env = harness({
        list,
        rows: [row],
        fetchImpl: () => new Promise(done => { resolve = done; }),
    });

    env.submit({ target: form, preventDefault() {} });
    env.submit({ target: form, preventDefault() {} });

    assert.equal(env.requests.length, 1);
    resolve({ ok: true });
    await setImmediate();
    assert.equal(row.removed, true);
});
