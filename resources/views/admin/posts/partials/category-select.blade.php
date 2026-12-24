<div class="admin-field">
    <label for="category" class="admin-field__label">Категория</label>
    <div class="admin-select">
        <select id="category" name="category" required>
            <option value="">Выберите категорию</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category', $selectedCategoryId ?? '') === (string) $category->id)>
                    {{ $category->parentId === null ? '' : '— ' }}{{ mb_ucfirst($category->displayName) }}
                </option>
            @endforeach
        </select>
        <x-admin.icon name="chevron-down" :size="18"/>
    </div>
</div>
