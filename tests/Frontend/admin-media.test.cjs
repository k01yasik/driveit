const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function setup() {
    const handlers = {};
    const image = { removeAttribute(name) { delete this[name]; } };
    const caption = {};
    const dialog = {
        open: false,
        querySelector: selector => selector === 'img' ? image : caption,
        addEventListener: (event, handler) => { handlers[event] = handler; },
        showModal() { this.open = true; },
        close() { this.open = false; handlers.close(); },
        getBoundingClientRect: () => ({ left: 10, top: 10, right: 100, bottom: 100 }),
    };
    const link = { href: '/storage/media/photo.jpg', dataset: { name: 'Фото.jpg' },
        addEventListener: (_, handler) => { handlers.open = handler; } };
    const document = {
        readyState: 'complete',
        querySelector: selector => selector === '.admin-media__viewer' ? dialog : null,
        querySelectorAll: selector => selector === '[data-media-preview]' ? [link] : [],
        addEventListener() {},
    };
    const { outputText } = ts.transpileModule(readFileSync('resources/assets/js/admin.ts', 'utf8'), {
        compilerOptions: { target: ts.ScriptTarget.ES2022 },
    });
    vm.runInNewContext(outputText, { document });
    return { handlers, image, caption, dialog };
}

test('media preview opens original image and closes on backdrop while retaining inside clicks', () => {
    const { handlers, image, caption, dialog } = setup();
    let prevented = false;
    handlers.open({ preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(dialog.open, true);
    assert.equal(image.src, '/storage/media/photo.jpg');
    assert.equal(image.alt, 'Фото.jpg');
    assert.equal(caption.textContent, 'Фото.jpg');
    handlers.click({ target: dialog, clientX: 50, clientY: 50 });
    assert.equal(dialog.open, true);
    handlers.click({ target: dialog, clientX: 0, clientY: 0 });
    assert.equal(dialog.open, false);
    assert.equal(image.src, undefined);
});

test('modified preview clicks keep the browser link behavior', () => {
    const { handlers, dialog } = setup();
    handlers.open({ ctrlKey: true, preventDefault() { assert.fail('modified click intercepted'); } });
    assert.equal(dialog.open, false);
});
