@props(['comment', 'action', 'back'])

<form action="{{ $action }}" method="POST" class="rd-comment-edit-form">
    @csrf
    @method('PATCH')
    <label class="rd-comment-edit-form__label" for="edit-comment-message">Комментарий</label>
    <textarea id="edit-comment-message" name="message" rows="8" maxlength="5000" required
              class="rd-comment-edit-form__input"
              @error('message') aria-invalid="true" aria-describedby="edit-comment-error" @enderror>{{ old('message', $comment->message) }}</textarea>
    @error('message')
        <p id="edit-comment-error" class="rd-comment-edit-form__error" role="alert">{{ $message }}</p>
    @enderror
    <p class="rd-comment-edit-form__hint">Изменения будут отправлены на модерацию.</p>
    <div class="rd-comment-edit-form__actions">
        <button class="rd-btn rd-btn--primary" type="submit">Сохранить</button>
        <a class="rd-btn rd-btn--outline" href="{{ $back }}">Отмена</a>
    </div>
</form>
