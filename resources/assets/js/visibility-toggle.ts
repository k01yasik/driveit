function initVisibilityForms(): void {
  document.querySelectorAll<HTMLFormElement>('[data-visibility-form]').forEach((form) => {
    const input = form.querySelector<HTMLInputElement>('[data-visibility-input]');
    const submit = form.querySelector<HTMLButtonElement>('[data-visibility-submit]');
    if (!input) return;

    // С JS кнопка «Сохранить» не нужна: переключение свитча сразу отправляет форму.
    if (submit) submit.hidden = true;
    input.addEventListener('change', () => {
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    });
  });
}

document.addEventListener('DOMContentLoaded', initVisibilityForms);
