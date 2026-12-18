const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadScript(name, globals) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', name);
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.CommonJS },
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, console, ...globals }, { filename });
    return exports;
}

test('the visibility switch hides the save button and submits the form on change', () => {
    let ready;
    let submitted = 0;
    const submit = { hidden: false };
    const input = {
        listeners: {},
        addEventListener(event, handler) { this.listeners[event] = handler; },
    };
    const form = {
        querySelector: selector => ({
            '[data-visibility-input]': input,
            '[data-visibility-submit]': submit,
        }[selector] ?? null),
        requestSubmit() { submitted++; },
    };
    loadScript('visibility-toggle.ts', {
        document: {
            addEventListener(_, handler) { ready = handler; },
            querySelectorAll: selector => (selector === '[data-visibility-form]' ? [form] : []),
        },
    });

    ready();
    assert.equal(submit.hidden, true);
    input.listeners.change();
    assert.equal(submitted, 1);
    input.listeners.change();
    assert.equal(submitted, 2);
});

test('the visibility toggle tolerates a form without an input', () => {
    let ready;
    const form = { querySelector: () => null };
    loadScript('visibility-toggle.ts', {
        document: {
            addEventListener(_, handler) { ready = handler; },
            querySelectorAll: () => [form],
        },
    });
    assert.doesNotThrow(() => ready());
});
