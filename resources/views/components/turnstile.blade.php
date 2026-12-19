@props(['form'])
@if (\App\Support\Turnstile::enabled($form))
    <div>
        <div class="cf-turnstile" data-sitekey="{{ \App\Support\Turnstile::siteKey() }}" data-theme="dark"></div>
        @error('turnstile')<p class="mt-1.5 text-xs text-hot">{{ $message }}</p>@enderror
    </div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
