@extends('layouts.dashboard', ['title' => __('Anti-bot'), 'subtitle' => __('Keep bots and throw-away accounts out')])

@use('App\Support\Settings')
@section('content')
<form method="post" action="{{ route('dashboard.antibot.update') }}" class="space-y-6">
    @csrf @method('put')
    <section class="card card-pad sm:p-8">
        <div class="form-section">{{ __('Cloudflare Turnstile') }}</div>
        <p class="hint mb-2">{{ __('Free, invisible captcha. Create a widget at dash.cloudflare.com > Turnstile and paste both keys.') }}</p>
        @include('dashboard.partials.row', ['name' => 'site_key', 'label' => __('Site key'), 'value' => Settings::get('antibot.site_key', config('services.turnstile.site_key'))])
        @include('dashboard.partials.row', ['name' => 'secret_key', 'type' => 'password', 'label' => __('Secret key'), 'placeholder' => (Settings::has('antibot.secret_key') || config('services.turnstile.secret_key')) ? '••••••••' : '', 'hint' => Settings::has('antibot.secret_key') ? __('Saved – leave empty to keep it.') : null, 'attrs' => 'autocomplete=off'])
        <div class="form-row">
            <span class="form-label">{{ __('Protect') }}</span>
            <div class="space-y-2.5 sm:pt-2.5">
                @foreach (['register' => __('Registration'), 'login' => __('Login'), 'reset' => __('Password reset request')] as $k => $label)
                    <label class="check"><input type="checkbox" name="forms[]" value="{{ $k }}" @checked(in_array($k, old('forms', $forms), true))> {{ $label }}</label>
                @endforeach
            </div>
        </div>
        <div class="form-row">
            <span class="form-label">{{ __('Status') }}</span>
            <label class="check sm:pt-2.5"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled))> <b>{{ __('Anti-bot check on') }}</b></label>
        </div>
    </section>

    <section class="card card-pad sm:p-8">
        <div class="form-section">{{ __('E-mail rules (registration)') }}</div>
        <div class="form-row">
            <span class="form-label">{{ __('Block') }}</span>
            <div class="space-y-2.5 sm:pt-2.5">
                <label class="check"><input type="checkbox" name="email_block_disposable" value="1" @checked(Settings::flag('antibot.email_block_disposable'))> {{ __('Disposable addresses (:n domains + their mail servers)', ['n' => number_format($disposable)]) }}</label>
                <label class="check"><input type="checkbox" name="email_block_free" value="1" @checked(Settings::flag('antibot.email_block_free'))> {{ __('Free webmail (:n domains: gmail, outlook …)', ['n' => $free]) }}</label>
            </div>
        </div>
        <div class="form-row">
            <label for="f-email_blocked">{{ __('Also block') }}</label>
            <div><textarea id="f-email_blocked" name="email_blocked" rows="4" class="input font-mono" placeholder="example.com">{{ old('email_blocked', Settings::get('antibot.email_blocked')) }}</textarea><p class="hint">{{ __('One domain per line. Subdomains are included.') }}</p></div>
        </div>
        <div class="form-row">
            <label for="f-email_allowed">{{ __('Always allow') }}</label>
            <div><textarea id="f-email_allowed" name="email_allowed" rows="3" class="input font-mono" placeholder="my-clan.com">{{ old('email_allowed', Settings::get('antibot.email_allowed')) }}</textarea><p class="hint">{{ __('These domains pass every e-mail rule.') }}</p></div>
        </div>
    </section>

    <section class="card card-pad sm:p-8">
        <div class="form-section">{{ __('VPN / proxy (proxycheck.io)') }}</div>
        <div class="form-row">
            <span class="form-label">{{ __('Status') }}</span>
            <div class="space-y-2.5 sm:pt-2.5">
                <label class="check"><input type="checkbox" name="vpn_enabled" value="1" @checked(Settings::flag('antibot.vpn_enabled'))> <b>{{ __('VPN check on') }}</b></label>
                <label class="check"><input type="checkbox" name="vpn_register" value="1" @checked(Settings::flag('antibot.vpn_register', true))> {{ __('Block registration') }}</label>
                <label class="check"><input type="checkbox" name="vpn_login" value="1" @checked(Settings::flag('antibot.vpn_login'))> {{ __('Block login (admins are never blocked)') }}</label>
            </div>
        </div>
        @include('dashboard.partials.row', ['name' => 'vpn_key', 'type' => 'password', 'label' => __('API key'), 'placeholder' => Settings::has('antibot.vpn_key') ? '••••••••' : __('optional'), 'hint' => __('Without a key 100 checks a day are free; results are cached for a day per IP.'), 'attrs' => 'autocomplete=off'])
    </section>

    <button class="btn btn-lime">{{ __('Save') }}</button>
</form>
@endsection
