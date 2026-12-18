const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setImmediate } = require('node:timers/promises');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadChatScript(name, globals = {}) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', name);
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
        fileName: filename,
    });
    const exports = {};
    const localModules = {
        './chat-message': 'chat-message.ts',
        './notification-bell': 'notification-bell.ts',
    };
    vm.runInNewContext(outputText, {
        exports, FormData, Headers,
        require: module => (module in localModules ? loadChatScript(localModules[module]) : require(module)),
        document: { addEventListener() {}, querySelector: () => null },
        ...globals,
    }, { filename });

    return exports;
}

function conversationHarness(visibilityState = 'visible') {
    const listeners = new Map();
    const handlers = new Map();
    const rendered = [];
    const reads = [];
    const counter = {
        textContent: '0',
        hidden: true,
        toggleAttribute(name, value) {
            assert.equal(name, 'hidden');
            this.hidden = value;
        },
    };
    const conversation = {
        dataset: { friend: '7', readUrl: '/user/alice/messages/bob/read' },
        querySelector(selector) {
            return rendered.some(html => html.includes(selector.slice(1, -1))) ? {} : null;
        },
        insertAdjacentHTML(position, html) {
            assert.equal(position, 'beforeend');
            rendered.push(html);
        },
    };
    const document = {
        visibilityState,
        querySelector(selector) {
            return {
                '.channel': { getAttribute: () => '3' },
                '[data-read-url]': conversation,
                '.messages-count': counter,
                'meta[name="csrf-token"]': { content: 'test-token' },
            }[selector] ?? null;
        },
        addEventListener(event, handler) {
            listeners.set(event, handler);
        },
    };
    const channel = {
        listen(event, handler) {
            handlers.set(event, handler);
            return this;
        },
        // уведомления приходят методом Echo .notification() (BroadcastNotificationCreated)
        notification(handler) {
            handlers.set('BroadcastNotificationCreated', handler);
            return this;
        },
    };
    loadChatScript('channel.ts', {
        document,
        window: { Echo: { private(name) { assert.equal(name, 'user.3'); return channel; } } },
        async fetch(url, options) {
            reads.push({ url, method: options.method, token: options.headers['X-CSRF-TOKEN'], body: JSON.parse(options.body) });
            return { ok: true };
        },
    });
    listeners.get('DOMContentLoaded')();

    return {
        counter, rendered, reads,
        receive: senderId => handlers.get('MessageSaved')({
            sender: { id: senderId, username: 'bob', profile_url: '/user/bob' },
            message: { id: 42, text: 'Hello', created_at: '2026-11-25' },
        }),
        async focus() {
            document.visibilityState = 'visible';
            listeners.get('visibilitychange')();
            await setImmediate();
        },
    };
}

test('a new message in the visible conversation is rendered as a friend bubble and marked read only once', async () => {
    const chat = conversationHarness();
    await chat.receive(7);
    await chat.receive(7);

    assert.equal(chat.rendered.length, 1);
    assert.match(chat.rendered[0], /rd-bubble--friend/);
    assert.match(chat.rendered[0], /data-message-id="42"/);
    assert.match(chat.rendered[0], /Hello/);
    assert.deepEqual(chat.reads, [{
        url: '/user/alice/messages/bob/read', method: 'PATCH', token: 'test-token', body: { id: 42 },
    }]);
    assert.equal(chat.counter.hidden, true);
});

test('messages remain unread while the tab is hidden or another conversation is open', async () => {
    const chat = conversationHarness('hidden');
    await chat.receive(7);
    await chat.receive(8);
    assert.equal(chat.rendered.length, 1);
    assert.equal(chat.reads.length, 0);
    assert.equal(chat.counter.textContent, '2');

    await chat.focus();
    assert.equal(chat.reads.length, 1);
    assert.equal(chat.counter.textContent, '1');
});

function messengerHarness({ fetchImpl } = {}) {
    const listeners = new Map();
    const rendered = [];
    const conversation = {
        dataset: { friend: '7', messageUrl: '/user/alice/messages/store' },
        querySelector: () => null,
        insertAdjacentHTML(_, html) { rendered.push(html); },
    };
    const input = {
        value: '',
        addEventListener(event, handler) { listeners.set('input:' + event, handler); },
    };
    const button = { disabled: false };
    const error = { hidden: true, textContent: '' };
    const form = {
        querySelector(selector) {
            return {
                '[data-message-input]': input,
                '[data-message-send]': button,
            }[selector] ?? null;
        },
        addEventListener(event, handler) { listeners.set('form:' + event, handler); },
    };
    loadChatScript('send-message.ts', {
        document: {
            querySelector(selector) {
                return {
                    '[data-message-url]': conversation,
                    '[data-message-form]': form,
                    '[data-message-error]': error,
                    'meta[name="csrf-token"]': { content: 'test-token' },
                }[selector] ?? null;
            },
            addEventListener(event, handler) { listeners.set('dom:' + event, handler); },
        },
        fetch: fetchImpl ?? (async () => ({ ok: true, json: async () => ({}) })),
    });
    listeners.get('dom:DOMContentLoaded')();

    return { listeners, rendered, conversation, input, button, error };
}

test('submitting the form escapes the text, converts line breaks, clears the input and renders an own bubble', async () => {
    const requests = [];
    let respond;
    const chat = messengerHarness({
        fetchImpl(url, options) {
            requests.push({ url, options });
            return new Promise(resolve => { respond = resolve; });
        },
    });

    chat.input.value = 'First <b>message</b>\nsecond line';
    chat.listeners.get('form:submit')({ preventDefault() {} });
    await setImmediate();

    assert.equal(requests.length, 1);
    assert.equal(requests[0].url, '/user/alice/messages/store');
    assert.equal(requests[0].options.method, 'POST');
    assert.equal(requests[0].options.headers.get('X-CSRF-TOKEN'), 'test-token');
    assert.equal(requests[0].options.body.get('friend_id'), '7');
    assert.equal(requests[0].options.body.get('message'), 'First &lt;b&gt;message&lt;/b&gt;<br>second line');
    assert.equal(chat.button.disabled, true);

    respond({
        ok: true,
        json: async () => ({
            url: '/user/alice', username: 'alice', avatar: null, time: '18 декабря, 2026 12:00',
            text: 'First &lt;b&gt;message&lt;/b&gt;<br>second line',
        }),
    });
    await setImmediate();

    assert.equal(chat.input.value, '');
    assert.equal(chat.button.disabled, false);
    assert.equal(chat.rendered.length, 1);
    assert.match(chat.rendered[0], /rd-bubble--own/);
    assert.match(chat.rendered[0], /18 декабря, 2026 12:00/);
    assert.doesNotMatch(chat.rendered[0], /data-message-id/);
    assert.equal(chat.error.hidden, true);
});

test('ctrl+enter sends, empty input does nothing and a newer draft is preserved', async () => {
    const requests = [];
    let respond;
    const chat = messengerHarness({
        fetchImpl(url, options) {
            requests.push({ url, options });
            return new Promise(resolve => { respond = resolve; });
        },
    });

    chat.input.value = '   ';
    chat.listeners.get('input:keydown')({ ctrlKey: true, key: 'Enter', preventDefault() {} });
    await setImmediate();
    assert.equal(requests.length, 0);

    chat.input.value = 'First message';
    let prevented = false;
    chat.listeners.get('input:keydown')({ ctrlKey: true, key: 'Enter', preventDefault() { prevented = true; } });
    await setImmediate();
    assert.equal(prevented, true);
    assert.equal(requests.length, 1);

    chat.input.value = 'New draft';
    respond({
        ok: true,
        json: async () => ({ url: '/user/alice', username: 'alice', avatar: null, time: '12:00', text: 'First message' }),
    });
    await setImmediate();

    assert.equal(chat.input.value, 'New draft');
    assert.equal(chat.rendered.length, 1);
});

test('a failed send keeps the text, shows an error and allows a retry', async () => {
    let attempt = 0;
    const chat = messengerHarness({
        fetchImpl() {
            attempt++;
            return Promise.resolve(attempt === 1
                ? { ok: false, status: 500 }
                : { ok: true, json: async () => ({ url: '/user/alice', username: 'alice', avatar: null, time: '12:00', text: 'Retry' }) });
        },
    });
    const originalConsoleError = console.error;
    console.error = () => {};

    try {
        chat.input.value = 'Retry me';
        chat.listeners.get('form:submit')({ preventDefault() {} });
        await setImmediate();

        assert.equal(chat.input.value, 'Retry me');
        assert.equal(chat.button.disabled, false);
        assert.equal(chat.error.hidden, false);
        assert.equal(chat.error.textContent, 'Не удалось отправить сообщение. Попробуйте ещё раз.');
        assert.equal(chat.rendered.length, 0);

        chat.listeners.get('form:submit')({ preventDefault() {} });
        await setImmediate();
    } finally {
        console.error = originalConsoleError;
    }

    assert.equal(attempt, 2);
    assert.equal(chat.input.value, '');
    assert.equal(chat.error.hidden, true);
    assert.equal(chat.rendered.length, 1);
});
