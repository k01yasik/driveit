<div class="author-post-field">
    <label for="{{ $field }}">{{ $label }}</label>
    @if (($type ?? null) === 'textarea')
        <textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $rows ?? 3 }}" maxlength="{{ $max }}" required
            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>{{ is_scalar($value) ? $value : '' }}</textarea>
    @else
        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type ?? 'text' }}" maxlength="{{ $max }}" value="{{ is_scalar($value) ? $value : '' }}" required
            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
    @endif
    @error($field)
        <p class="author-post-error" id="{{ $field }}-error">{{ $message }}</p>
    @enderror
</div>
