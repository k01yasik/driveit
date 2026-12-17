const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setImmediate } = require('node:timers/promises');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadFriendAction(globals = {}) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', 'friend-action.ts');
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
        fileName: filename,
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, FormData, console, ...globals }, { filename });
    return exports;
}

function documentHarness({ metaToken = 'csrf-token', template = null, button }) {
    const listeners = new Map();
    return {
        document: {
            addEventListener(name, handler) { listeners.set(name, handler); },
            querySelector(selector) {
                if (selector === 'meta[name="csrf-token"]') {
                    return metaToken === null ? null : { getAttribute: () => metaToken };
                }
                if (selector === '#friend-outgoing-template') {
                    return template;
                }
                return null;
            },
        },
        ready() { listeners.get('DOMContentLoaded')(); },
        click() {
            listeners.get('click')({ target: { closest: (selector) => selector === '[data-friend-action="add"]' ? button : null }, preventDefault() {} });
        },
    };
}

test('friend action sends one request with the csrf token and swaps the button to the outgoing template', async () => {
    const button = { dataset: { friend: '5', friendUrl: '/user/friends/add' }, textContent: 'Добавить в друзья' };
    const replaced = [];
    button.replaceWith = node => replaced.push(node);
    const templateNode = { textContent: 'Заявка отправлена' };
    const harness = documentHarness({
        button,
        template: { content: { cloneNode: () => ({ firstElementChild: templateNode }) } },
    });
    const requests = [];
    let resolveRequest;
    loadFriendAction({
        document: harness.document,
        ...{
            fetch(url, options) {
                requests.push({ url, options });
                return new Promise(resolve => { resolveRequest = resolve; });
            },
        },
    });

    harness.ready();
    harness.click();
    harness.click();

    assert.equal(requests.length, 1);
    assert.equal(requests[0].url, '/user/friends/add');
    assert.equal(requests[0].options.method, 'POST');
    assert.equal(requests[0].options.body.get('friend_id'), '5');
    assert.equal(requests[0].options.headers['X-CSRF-TOKEN'], 'csrf-token');
    assert.equal(requests[0].options.headers['X-Requested-With'], 'XMLHttpRequest');

    resolveRequest({ ok: true });
    await setImmediate();

    assert.equal(replaced.length, 1);
    assert.equal(replaced[0].textContent, 'Заявка отправлена');
});

test('friend action falls back to a disabled label without a template and recovers after a failed request', async () => {
    const button = { dataset: { friend: '9', friendUrl: '/user/friends/add' }, textContent: 'Добавить в друзья', disabled: false };
    const harness = documentHarness({ metaToken: null, button });
    const responses = [];
    loadFriendAction({
        document: harness.document,
        fetch(url, options) {
            assert.equal(options.headers['X-CSRF-TOKEN'], undefined);
            return { ok: false, status: 500 };
        },
    });
    const originalConsoleError = console.error;
    console.error = () => {};
    try {
        harness.ready();
        harness.click();
        await setImmediate();
    } finally {
        console.error = originalConsoleError;
    }
    assert.equal(button.disabled, false);
    assert.equal(button.textContent, 'Добавить в друзья');
    assert.equal(button.dataset.pending, undefined);

    // повторный клик после ошибки снова отправляет запрос и при успехе меняет подпись
    const harness2 = documentHarness({ button });
    let sent = 0;
    loadFriendAction({
        document: harness2.document,
        fetch() { sent++; return Promise.resolve({ ok: true }); },
    });
    harness2.ready();
    harness2.click();
    await setImmediate();
    assert.equal(sent, 1);
    assert.equal(button.dataset.friendAction, 'outgoing');
    assert.equal(button.disabled, true);
    assert.equal(button.textContent, 'Заявка отправлена');
    harness2.click();
    assert.equal(sent, 1);
});
