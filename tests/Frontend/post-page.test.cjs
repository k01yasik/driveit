const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadScript(name, globals = {}) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', name);
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, console, ...globals }, { filename });
    return exports;
}

test('copy link uses the clipboard api when it is available', async () => {
    let copied = '';
    const { copyText } = loadScript('post-share.ts', {
        navigator: { clipboard: { writeText: async (text) => { copied = text; } } },
    });

    assert.equal(await copyText('https://driveit.site/posts/bmw-e46'), true);
    assert.equal(copied, 'https://driveit.site/posts/bmw-e46');
});

test('copy link falls back to execCommand and reports failure honestly', async () => {
    let removed = false;
    let selected = false;
    const area = {
        value: '', style: {},
        setAttribute() {},
        select() { selected = true; },
        remove() { removed = true; },
    };
    const { copyText } = loadScript('post-share.ts', {
        navigator: {},
        document: {
            createElement: () => area,
            body: { append() {} },
            execCommand: (command) => command === 'copy',
        },
    });

    assert.equal(await copyText('https://driveit.site/posts/bmw-e46'), true);
    assert.equal(area.value, 'https://driveit.site/posts/bmw-e46');
    assert.equal(selected, true);
    assert.equal(removed, true);

    const failed = loadScript('post-share.ts', {
        navigator: {},
        document: {
            createElement: () => ({ ...area, remove() {} }),
            body: { append() {} },
            execCommand: () => false,
        },
    });
    assert.equal(await failed.copyText('x'), false);
});

test('share status text differs for success and failure', () => {
    const { shareStatusText } = loadScript('post-share.ts');
    assert.match(shareStatusText(true), /скопирована/i);
    assert.match(shareStatusText(false), /Не удалось/);
});

test('comment editor maps toolbar actions to execCommand and validates links', () => {
    const { commentCommand } = loadScript('comment-editor.ts');
    const plain = (value) => JSON.parse(JSON.stringify(value));

    assert.deepEqual(plain(commentCommand('bold')), { command: 'bold' });
    assert.deepEqual(plain(commentCommand('italic')), { command: 'italic' });
    assert.deepEqual(plain(commentCommand('quote')), { command: 'formatBlock', value: 'blockquote' });
    assert.deepEqual(plain(commentCommand('ul')), { command: 'insertUnorderedList' });
    assert.deepEqual(plain(commentCommand('ol')), { command: 'insertOrderedList' });
    assert.deepEqual(plain(commentCommand('link', ' https://driveit.site/posts/x ')), {
        command: 'createLink', value: 'https://driveit.site/posts/x',
    });
    assert.equal(commentCommand('link', 'javascript:alert(1)'), null);
    assert.equal(commentCommand('link', '   '), null);
    assert.equal(commentCommand('unknown'), null);
});
