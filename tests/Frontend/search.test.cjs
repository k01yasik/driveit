const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadSearchScript() {
    const file = path.resolve(__dirname, '../../resources/assets/js/header-search.ts');
    const source = ts.transpileModule(readFileSync(file, 'utf8'), {
        compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
        fileName: file,
    }).outputText;
    const exports = {};
    vm.runInNewContext(source, {
        exports,
        setTimeout,
        clearTimeout,
        console,
        encodeURIComponent,
    }, { filename: file });

    return exports;
}

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
// Объекты из vm-контекста живут в другом realm — сравниваем через JSON-копию.
const plain = (value) => JSON.parse(JSON.stringify(value));

test('a one-character query shows the static examples and does not call the endpoint', async () => {
    const { SuggestLoader } = loadSearchScript();
    const calls = [];
    const states = [];
    const loader = new SuggestLoader({
        delay: 0,
        load: async (query) => { calls.push(query); return []; },
        onState: (state) => states.push(state),
    });

    loader.update('з');
    await wait(20);

    assert.deepEqual(calls, []);
    assert.deepEqual(plain(states.at(-1)), { query: 'з', items: null, loading: false });
});

test('the query is trimmed and requested once after the debounce delay', async () => {
    const { SuggestLoader } = loadSearchScript();
    const calls = [];
    const states = [];
    const loader = new SuggestLoader({
        delay: 5,
        load: async (query) => { calls.push(query); return [{ id: 1, name: 'Зимняя заметка', url: '/posts/zima' }]; },
        onState: (state) => states.push(state),
    });

    loader.update('  зима  ');
    assert.deepEqual(calls, []);
    await wait(30);

    assert.deepEqual(calls, ['зима']);
    assert.deepEqual(plain(states.at(-1)), {
        query: 'зима',
        items: [{ id: 1, name: 'Зимняя заметка', url: '/posts/zima' }],
        loading: false,
    });
});

test('typing fast only requests the last query', async () => {
    const { SuggestLoader } = loadSearchScript();
    const calls = [];
    const loader = new SuggestLoader({
        delay: 10,
        load: async (query) => { calls.push(query); return []; },
        onState: () => {},
    });

    loader.update('зи');
    loader.update('зим');
    loader.update('зима');
    await wait(40);

    assert.deepEqual(calls, ['зима']);
});

test('a stale response is ignored when a newer query was typed', async () => {
    const { SuggestLoader } = loadSearchScript();
    const resolvers = [];
    const states = [];
    const loader = new SuggestLoader({
        delay: 0,
        load: (query) => new Promise((resolve) => resolvers.push({ query, resolve })),
        onState: (state) => states.push(state),
    });

    loader.update('зима');
    await wait(10);
    loader.update('зимний');
    await wait(10);

    resolvers[1].resolve([{ id: 2, name: 'Зимний маршрут', url: '/posts/zimniy' }]);
    await wait(10);
    resolvers[0].resolve([{ id: 1, name: 'Зимняя заметка', url: '/posts/zima' }]);
    await wait(10);

    const withItems = states.filter((state) => state.items !== null);
    assert.deepEqual(plain(withItems), [{
        query: 'зимний',
        items: [{ id: 2, name: 'Зимний маршрут', url: '/posts/zimniy' }],
        loading: false,
    }]);
});

test('a failed request resolves to an empty suggestion list', async () => {
    const { SuggestLoader } = loadSearchScript();
    const states = [];
    const loader = new SuggestLoader({
        delay: 0,
        load: async () => { throw new Error('network down'); },
        onState: (state) => states.push(state),
    });

    loader.update('зима');
    await wait(20);

    assert.deepEqual(plain(states.at(-1)), { query: 'зима', items: [], loading: false });
});

test('the suggest URL encodes the query and trims the trailing slash of the action', () => {
    const { suggestUrl } = loadSearchScript();

    assert.equal(
        suggestUrl('https://driveit.site/search/', 'масло & фильтр'),
        'https://driveit.site/search/suggest?search=' + encodeURIComponent('масло & фильтр'),
    );
});
