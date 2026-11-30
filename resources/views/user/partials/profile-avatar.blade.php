<div>
    <div class="avatar">
        <div class="avatar-inner circle">
            <img src="{{ $user['profile']['avatar'] ?? asset('storage/avatars/user.svg') }}" alt="">
        </div>
    </div>
    @if ($currentUserProfile)
        <form method="POST" action="{{ route('user.avatar.upload') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="profile_form" value="1">
            <label for="profile-avatar-file">Обновить аватар</label>
            <input type="file" id="profile-avatar-file" name="avatar_upload" accept="image/jpeg,image/png,image/webp" required>
            <button type="submit" class="button">Сохранить аватар</button>
            @error('avatar_upload')
                <span role="alert">{{ $message }}</span>
            @enderror
        </form>
    @endif
</div>
