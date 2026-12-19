@extends('layouts.dashboard', ['title' => __('Mail'), 'subtitle' => __('How XLRstats sends e-mail (confirmations, password resets)')])

@use('App\Support\Settings')
@php $p = old('provider', $provider); @endphp
@section('content')
<div class="callout">{{ __('Settings here override the .env file. Secrets are stored encrypted. Without a provider here, .env is used (now: :m).', ['m' => $env]) }}</div>

<form method="post" action="{{ route('dashboard.mail.update') }}" class="card card-pad mt-6 sm:p-8" data-mail>
    @csrf @method('put')
    <div class="form-section">{{ __('Provider') }}</div>
    <div class="form-row">
        <label for="f-provider">{{ __('Send mail with') }}</label>
        <select id="f-provider" name="provider" class="input">
            <option value="" @selected($p === '')>{{ __('.env settings') }}</option>
            <option value="brevo" @selected($p === 'brevo')>{{ __('Brevo API (recommended)') }}</option>
            <option value="smtp" @selected($p === 'smtp')>SMTP</option>
            <option value="log" @selected($p === 'log')>{{ __('Do not send, write to the log') }}</option>
        </select>
    </div>

    <div data-for="brevo">
        @include('dashboard.partials.row', ['name' => 'brevo_key', 'type' => 'password', 'label' => __('Brevo API key'), 'placeholder' => Settings::has('mail.brevo_key') ? '••••••••' : '', 'hint' => Settings::has('mail.brevo_key') ? __('Saved – leave empty to keep it.') : __('From brevo.com > SMTP & API > API keys.'), 'attrs' => 'autocomplete=off'])
        @if (Settings::has('mail.brevo_key'))<div class="form-row -mt-3"><span></span><label class="check"><input type="checkbox" name="brevo_key_clear" value="1"> {{ __('Remove the saved key') }}</label></div>@endif
    </div>
    <div data-for="smtp">
        @include('dashboard.partials.row', ['name' => 'smtp_host', 'label' => __('SMTP host'), 'value' => Settings::get('mail.smtp_host')])
        <div class="form-row">
            <label for="f-smtp_encryption">{{ __('Encryption / port') }}</label>
            <div class="flex max-w-md gap-2">
                <select id="f-smtp_encryption" name="smtp_encryption" class="input">
                    @foreach (['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => __('none')] as $k => $v)<option value="{{ $k }}" @selected(old('smtp_encryption', Settings::get('mail.smtp_encryption', 'tls')) === $k)>{{ $v }}</option>@endforeach
                </select>
                <input name="smtp_port" value="{{ old('smtp_port', Settings::get('mail.smtp_port')) }}" placeholder="587" inputmode="numeric" class="input w-28" aria-label="{{ __('Port') }}">
            </div>
        </div>
        @include('dashboard.partials.row', ['name' => 'smtp_username', 'label' => __('SMTP user'), 'value' => Settings::get('mail.smtp_username'), 'attrs' => 'autocomplete=off'])
        @include('dashboard.partials.row', ['name' => 'smtp_password', 'type' => 'password', 'label' => __('SMTP password'), 'placeholder' => Settings::has('mail.smtp_password') ? '••••••••' : '', 'hint' => Settings::has('mail.smtp_password') ? __('Saved – leave empty to keep it.') : null, 'attrs' => 'autocomplete=new-password'])
    </div>

    <div class="form-section">{{ __('Sender') }}</div>
    @include('dashboard.partials.row', ['name' => 'from_address', 'type' => 'email', 'label' => __('From address'), 'value' => Settings::get('mail.from_address'), 'placeholder' => config('mail.from.address'), 'hint' => __('Must be a sender confirmed at your mail provider.')])
    @include('dashboard.partials.row', ['name' => 'from_name', 'label' => __('From name'), 'value' => Settings::get('mail.from_name'), 'placeholder' => config('mail.from.name')])

    <div class="form-section">{{ __('Test') }}</div>
    @include('dashboard.partials.row', ['name' => 'test_to', 'type' => 'email', 'label' => __('Send test mail to'), 'value' => auth()->user()->email])

    <div class="form-row"><span></span>
        <div class="flex flex-wrap gap-3">
            <button class="btn btn-lime" name="action" value="save">{{ __('Save') }}</button>
            <button class="btn btn-ghost" name="action" value="test"><x-icon name="mail" :size="15" /> {{ __('Save and send test mail') }}</button>
        </div>
    </div>
</form>
<script>
    (() => {
        const f = document.querySelector('[data-mail]'), sel = f.querySelector('[name=provider]');
        const sync = () => f.querySelectorAll('[data-for]').forEach((el) => el.hidden = el.dataset.for !== sel.value);
        sel.addEventListener('change', sync); sync();
    })();
</script>
@endsection
