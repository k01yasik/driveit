document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector<HTMLFormElement>('[data-author-post-form]');
    if (!form) return;

    const publication = form.querySelector<HTMLSelectElement>('#publication');
    const dateField = form.querySelector<HTMLElement>('[data-author-post-date]');
    const dateInput = form.querySelector<HTMLInputElement>('#publish_at');
    if (publication && dateField && dateInput) {
        const updateDateField = () => {
            const scheduled = publication.value === 'schedule';
            dateField.hidden = !scheduled;
            dateInput.disabled = !scheduled;
            dateInput.required = scheduled;
        };
        publication.addEventListener('change', updateDateField);
        updateDateField();
    }

    const source = form.querySelector<HTMLTextAreaElement>('#author-post-body');
    const editor = form.querySelector<HTMLElement>('#author-post-rich-body');
    const toolbar = form.querySelector<HTMLElement>('[data-author-post-toolbar]');
    if (!source || !editor || !toolbar) return;

    editor.innerHTML = source.value;
    editor.hidden = false;
    toolbar.hidden = false;
    source.hidden = true;
    source.required = false;
    form.querySelector('label[for="author-post-body"]')?.addEventListener('click', () => editor.focus());

    toolbar.querySelectorAll<HTMLButtonElement>('[data-format]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            editor.focus();
            document.execCommand(button.dataset.format ?? '');
        });
    });
    editor.addEventListener('paste', (event) => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData?.getData('text/plain') ?? '');
    });
    editor.addEventListener('drop', (event) => event.preventDefault());
    form.addEventListener('submit', () => {
        source.value = editor.innerHTML;
    });
});
