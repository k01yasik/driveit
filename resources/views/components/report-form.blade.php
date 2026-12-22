@props(['type', 'id'])

<details class="rd-report">
    <summary class="rd-comment__action rd-report__toggle">Пожаловаться</summary>
    <form class="rd-report__form" method="POST" action="{{ route('reports.store') }}">
        @csrf
        <input type="hidden" name="reportable_type" value="{{ $type }}">
        <input type="hidden" name="reportable_id" value="{{ $id }}">
        <label class="rd-report__field">
            <span>Причина</span>
            <select name="reason" required>
                @foreach (\App\Report::REASONS as $value => $label)
                    <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="rd-report__field">
            <span>Подробности</span>
            <textarea name="description" rows="2" maxlength="1000" placeholder="Что нарушено (необязательно)">{{ old('description') }}</textarea>
        </label>
        <button type="submit" class="rd-comment__action">Отправить жалобу</button>
    </form>
</details>
