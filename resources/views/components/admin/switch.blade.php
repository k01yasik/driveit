@props(['name' => null, 'checked' => false, 'label' => null])

<label class="admin-switch">
    <input type="checkbox" @if ($name) name="{{ $name }}" @endif @checked($checked)
           @if ($label) aria-label="{{ $label }}" @endif>
    <span class="admin-switch__track" aria-hidden="true"></span>
</label>
