@extends('layouts.app', ['title' => __('Log in')])

@section('content')
<x-auth-card :title="__('Log in')" :subtitle="__('Welcome back, soldier.')">
    <form method="post" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field name="login" :label="__('E-mail or username')" required autofocus autocomplete="username" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
        <x-turnstile form="login" />
        <button class="btn btn-lime w-full">{{ __('Log in') }}</button>
    </form>
    <div class="mt-4 flex justify-between text-sm">
        <a href="{{ route('password.request') }}" class="link">{{ __('Forgot password?') }}</a>
        @if (session('can_resend'))
            <form method="post" action="{{ route('verification.resend') }}">@csrf<button class="link">{{ __('Send confirmation again') }}</button></form>
        @endif
    </div>
    @if (config('xlrstats.registration', true))
        <x-slot:footer>{{ __('No account yet?') }} <a href="{{ route('register') }}" class="link">{{ __('Register') }}</a></x-slot:footer>
    @endif
</x-auth-card>
@endsection
