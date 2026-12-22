@props(['action' => 'registration'])
@if (config('recaptcha.public_key'))
<script src="https://www.google.com/recaptcha/api.js?render={{ config('recaptcha.public_key') }}"></script>
<script>
    const registrationToken = document.getElementById('recaptcha_token');
    const registrationForm = registrationToken.form;
    let fetchingCaptcha = false;

    registrationForm.addEventListener('submit', function (event) {
        if (registrationToken.value) {
            return;
        }

        event.preventDefault();
        if (fetchingCaptcha) {
            return;
        }

        if (typeof grecaptcha === 'undefined') {
            alert('Не удалось загрузить reCAPTCHA. Попробуйте ещё раз.');
            return;
        }

        fetchingCaptcha = true;
        grecaptcha.ready(function () {
            grecaptcha.execute(@json(config('recaptcha.public_key')), {action: @json($action)})
                .then(function (token) {
                    registrationToken.value = token;
                    registrationForm.requestSubmit();
                })
                .catch(function () {
                    alert('Не удалось пройти проверку reCAPTCHA. Попробуйте ещё раз.');
                })
                .finally(function () {
                    registrationToken.value = '';
                    fetchingCaptcha = false;
                });
        });
    });
</script>
@endif
