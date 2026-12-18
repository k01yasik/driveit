const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { setImmediate } = require('node:timers/promises');
const { test } = require('node:test');
const vm = require('node:vm');
const ts = require('typescript');

function loadScript(name, globals) {
    const filename = path.resolve(__dirname, '../../resources/assets/js', name);
    const { outputText } = ts.transpileModule(readFileSync(filename, 'utf8'), {
        compilerOptions: { target: ts.ScriptTarget.ES2022, module: ts.ModuleKind.CommonJS },
    });
    const exports = {};
    vm.runInNewContext(outputText, { exports, FormData, URLSearchParams, console, ...globals }, { filename });
    return exports;
}

test('photo markup escapes fields and includes owner controls', () => {
    const { photoMarkup } = loadScript('album-photo.ts', {});
    const html = photoMarkup(
        { id: 7, url: '/photos/7.jpg', url_thumbnail: '/thumbs/7.jpg', name: 'Казань <b>"7".jpg' },
        { albumId: 5, coverUrl: '/user/alice/albums/photos/cover' },
    );

    assert.match(html, /data-photo-id="7"/);
    assert.match(html, /data-url="\/photos\/7\.jpg"/);
    assert.match(html, /data-thumb="\/thumbs\/7\.jpg"/);
    assert.match(html, /src="\/thumbs\/7\.jpg"/);
    assert.match(html, /alt="Казань &lt;b&gt;&quot;7&quot;\.jpg"/);
    assert.match(html, /data-photo-open/);
    assert.match(html, /data-photo-delete data-id="7" data-album="5"/);
    assert.match(html, /data-photo-cover data-image-id="7" data-cover-url="\/user\/alice\/albums\/photos\/cover"/);
    assert.match(html, /data-photo-like data-id="7" aria-pressed="false" data-liked="false"/);
    assert.match(html, /data-photo-likes>0</);

    const noThumb = photoMarkup({ id: 8, url: '/photos/8.jpg', url_thumbnail: null, name: 'b.jpg' }, { albumId: 5, coverUrl: '/cover' });
    assert.match(noThumb, /src="\/photos\/8\.jpg"/);
    assert.match(noThumb, /data-thumb="\/photos\/8\.jpg"/);
});

test('the cover button sends a spoofed PATCH and moves the badge to the chosen photo', async () => {
    let click;
    const badge = { textContent: '', className: '', attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } };
    const existingBadge = { removed: false, remove() { this.removed = true; } };
    const chosen = { dataset: { photoId: '7' }, appended: [], querySelector: () => null, appendChild(node) { this.appended.push(node); } };
    const other = { dataset: { photoId: '8' }, querySelector: selector => (selector === '[data-photo-cover-badge]' ? existingBadge : null) };
    const button = { dataset: { imageId: '7', coverUrl: '/user/alice/albums/photos/cover' }, closest: selector => (selector === '[data-photo-cover]' ? button : null) };
    let resolveRequest;
    const requests = [];
    loadScript('album-cover.ts', {
        document: {
            addEventListener(_, handler) { click = handler; },
            querySelector: () => ({ content: 'token' }),
            querySelectorAll: selector => (selector === '[data-photo]' ? [chosen, other] : []),
            createElement: () => badge,
        },
        fetch(url, options) {
            requests.push({ url, method: options.method, imageId: options.body.get('image_id'), spoof: options.body.get('_method'), token: options.headers['X-CSRF-TOKEN'] });
            return new Promise(resolve => { resolveRequest = resolve; });
        },
    });

    click({ target: { closest: selector => (selector === '[data-photo-cover]' ? button : null) } });
    assert.deepEqual(requests, [{
        url: '/user/alice/albums/photos/cover', method: 'POST', imageId: '7', spoof: 'PATCH', token: 'token',
    }]);
    resolveRequest({ ok: true, json: async () => ({ cover: '/thumbs/7.jpg' }) });
    await setImmediate();

    assert.equal(existingBadge.removed, true);
    assert.equal(chosen.appended.length, 1);
    assert.equal(chosen.appended[0].textContent, 'Обложка');
    assert.equal(chosen.appended[0].className, 'rd-photo__cover-badge');
    assert.equal(button.dataset.pending, undefined);
});

test('album upload sends files, inserts returned photos and hides the empty state', async () => {
    let ready;
    let uploaded = 0;
    const grid = {
        inserted: [],
        insertAdjacentHTML(position, html) { this.inserted.push([position, html]); },
        querySelectorAll: () => ({ length: uploaded + grid.inserted.length }),
    };
    const input = {
        files: [], value: 'chosen.jpg', disabled: false, listeners: {},
        addEventListener(event, handler) { this.listeners[event] = handler; },
    };
    const progress = { hidden: true };
    const error = { hidden: true, textContent: '' };
    const empty = { hidden: false };
    const count = { textContent: '0 фото' };
    const root = {
        dataset: { uploadUrl: '/user/albums/image/upload', albumName: 'photos', albumId: '5', coverUrl: '/cover' },
        listeners: {},
        addEventListener(event, handler) { this.listeners[event] = handler; },
        classList: { add() {}, remove() {} },
        querySelector: selector => ({
            '[data-album-upload-input]': input,
            '[data-album-upload-progress]': progress,
            '[data-album-upload-error]': error,
        }[selector] ?? null),
    };
    const requests = [];
    const responses = [
        { ok: false, status: 422 },
        { ok: true, json: async () => ({ images: [{ id: 9, url: '/photos/9.jpg', url_thumbnail: '/thumbs/9.jpg', name: 'Новое.jpg' }] }) },
    ];
    const photoModule = loadScript('album-photo.ts', {});
    loadScript('album-upload-image.ts', {
        require: name => (name === './album-photo' ? photoModule : null),
        document: {
            addEventListener(_, handler) { ready = handler; },
            querySelector: selector => ({
                '[data-album-upload]': root,
                '[data-album-grid]': grid,
                '[data-album-empty]': empty,
                '[data-album-count]': count,
                'meta[name="csrf-token"]': { content: 'token' },
            }[selector] ?? null),
        },
        fetch(url, options) {
            requests.push({ url, method: options.method, album: options.body.get('album_name'), files: options.body.getAll('images_upload[]'), token: options.headers['X-CSRF-TOKEN'] });
            return Promise.resolve(responses.shift());
        },
    });
    ready();

    input.files = [{ name: 'bad.gif' }];
    await input.listeners.change();
    assert.equal(error.hidden, false);
    assert.match(error.textContent, /Не удалось загрузить/);
    assert.equal(progress.hidden, true);
    assert.equal(input.disabled, false);
    assert.equal(input.value, '');
    assert.equal(grid.inserted.length, 0);

    input.files = [{ name: 'Новое.jpg' }];
    await input.listeners.change();
    assert.equal(requests.length, 2);
    assert.equal(requests[1].url, '/user/albums/image/upload');
    assert.equal(requests[1].method, 'POST');
    assert.equal(requests[1].album, 'photos');
    assert.equal(requests[1].files.length, 1);
    assert.equal(requests[1].token, 'token');
    assert.equal(error.hidden, true);
    assert.equal(progress.hidden, true);
    assert.equal(input.disabled, false);
    assert.equal(grid.inserted.length, 1);
    assert.equal(grid.inserted[0][0], 'beforeend');
    assert.match(grid.inserted[0][1], /data-photo-id="9"/);
    assert.match(grid.inserted[0][1], /Новое\.jpg/);
    assert.equal(empty.hidden, true);
    assert.equal(count.textContent, '1 фото');

    let prevented = false;
    root.listeners.drop({ preventDefault() { prevented = true; }, dataTransfer: { files: [{ name: 'drop.jpg' }] } });
    await setImmediate();
    assert.equal(prevented, true);
    assert.equal(requests.length, 3);
});

test('deleting a photo removes its tile, updates the count and reveals the empty state', async () => {
    let click;
    const photos = [];
    const photo = {
        removed: false,
        remove() { this.removed = true; photos.splice(photos.indexOf(this), 1); },
    };
    photos.push(photo);
    const grid = { querySelectorAll: () => photos };
    const count = { textContent: '1 фото' };
    const empty = { hidden: true };
    const button = {
        dataset: { id: '5', album: '3' },
        closest: selector => (selector === '[data-photo]' ? photo : null),
    };
    const requests = [];
    loadScript('image-delete.ts', {
        document: {
            addEventListener(_, handler) { click = handler; },
            querySelector: selector => ({
                '[data-album-grid]': grid,
                '[data-album-count]': count,
                '[data-album-empty]': empty,
                'meta[name="csrf-token"]': { content: 'token' },
            }[selector] ?? null),
        },
        fetch(url, options) {
            requests.push({ url, method: options.method, token: options.headers['X-CSRF-TOKEN'] });
            return Promise.resolve({ ok: true, json: async () => ({ success: true }) });
        },
    });

    await click({ target: { closest: selector => (selector === '[data-photo-delete]' ? button : null) } });
    await setImmediate();

    assert.deepEqual(requests, [{ url: '/user/image/delete?album=3&id=5', method: 'DELETE', token: 'token' }]);
    assert.equal(photo.removed, true);
    assert.equal(count.textContent, '0 фото');
    assert.equal(empty.hidden, false);
});

test('confirm-submit asks for confirmation and cancels the submission when declined', () => {
    let submit;
    const answers = [false, true];
    const window = { confirm: () => answers.shift() };
    loadScript('confirm-submit.ts', {
        window,
        document: { addEventListener(_, handler) { submit = handler; } },
    });

    const form = { dataset: { confirm: 'Удалить альбом «photos»?' } };
    const event = { target: { closest: selector => (selector === '[data-confirm-submit]' ? form : null) }, prevented: false, preventDefault() { this.prevented = true; } };
    submit(event);
    assert.equal(event.prevented, true);

    const confirmed = { target: { closest: selector => (selector === '[data-confirm-submit]' ? form : null) }, prevented: false, preventDefault() { this.prevented = true; } };
    submit(confirmed);
    assert.equal(confirmed.prevented, false);

    const plain = { target: { closest: () => null }, prevented: false, preventDefault() { this.prevented = true; } };
    submit(plain);
    assert.equal(plain.prevented, false);
});
