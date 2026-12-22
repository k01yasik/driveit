@extends('layouts.rd', ['hideHero' => true])

@section('content')
    <div class="rd-container">
        <article class="rd-static-page">
            <h1>Двухфакторная аутентификация</h1>

            @if (session('status'))
                <p class="rd-post-flash" role="status">{{ session('status') }}</p>
            @endif

            @if ($enabled)
                <p>2FA включена для вашего аккаунта.</p>

                @if (!empty($recoveryCodes))
                    <section>
                        <h2>Резервные коды</h2>
                        <p>Сохраните коды — они показываются один раз.</p>
                        <ul>
                            @foreach ($recoveryCodes as $recoveryCode)
                                <li><code>{{ $recoveryCode }}</code></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <form method="POST" action="{{ route('user.two-factor.recovery-codes', ['username' => $user->username]) }}">
                    @csrf
                    <button type="submit" class="rd-btn">Перегенерировать резервные коды</button>
                </form>

                <form method="POST" action="{{ route('user.two-factor.disable', ['username' => $user->username]) }}">
                    @csrf
                    <label for="disable-code">Код для отключения</label>
                    <input id="disable-code" name="code" type="text" required>
                    @if ($errors->has('code'))
                        <p class="rd-field__error" role="alert">{{ $errors->first('code') }}</p>
                    @endif
                    <button type="submit" class="rd-btn">Отключить 2FA</button>
                </form>
            @elseif ($pendingSecret)
                <p>Отсканируйте QR-код или введите секрет вручную в приложении-аутентификаторе.</p>
                <p><code>{{ $pendingSecret }}</code></p>
                <p><a href="{{ $otpauthUrl }}">{{ $otpauthUrl }}</a></p>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($otpauthUrl) }}" alt="QR-код 2FA" width="200" height="200">

                <form method="POST" action="{{ route('user.two-factor.confirm', ['username' => $user->username]) }}">
                    @csrf
                    <label for="confirm-code">Код из приложения</label>
                    <input id="confirm-code" name="code" type="text" inputmode="numeric" required>
                    @if ($errors->has('code'))
                        <p class="rd-field__error" role="alert">{{ $errors->first('code') }}</p>
                    @endif
                    <button type="submit" class="rd-btn rd-btn--solid">Подтвердить и включить</button>
                </form>
            @else
                <p>2FA пока не настроена.@if ($required) Для вашей роли она рекомендована/обязательна.@endif</p>
                <form method="POST" action="{{ route('user.two-factor.setup', ['username' => $user->username]) }}">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn--solid">Настроить 2FA</button>
                </form>
            @endif
        </article>
    </div>
@endsection
