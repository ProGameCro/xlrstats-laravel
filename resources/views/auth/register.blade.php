@extends('layouts.app', ['title' => __('Register')])

@section('content')
<x-auth-card :title="__('Create an account')" :subtitle="__('Link your players, show your clan tag and more.')">
    <form method="post" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-field name="username" :label="__('Username')" required autofocus autocomplete="username" maxlength="32" />
        <x-field name="email" type="email" :label="__('E-mail')" required autocomplete="email" />
        <x-field name="password" type="password" :label="__('Password')" required autocomplete="new-password" :hint="__('At least 8 characters.')" />
        <x-field name="password_confirmation" type="password" :label="__('Repeat password')" required autocomplete="new-password" />
        <label class="flex items-start gap-2.5 text-sm">
            <input type="checkbox" name="tos" value="1" @checked(old('tos')) class="mt-0.5 size-4 accent-[#c4f03c]">
            <span>{!! __('I accept the :link.', ['link' => '<a href="' . e(route('tos')) . '" class="link" target="_blank">' . e(__('terms of service')) . '</a>']) !!}</span>
        </label>
        @error('tos')<p class="text-xs text-hot">{{ $message }}</p>@enderror
        <x-turnstile form="register" />
        <button class="btn btn-lime w-full">{{ __('Register') }}</button>
    </form>
    <x-slot:footer>{{ __('Already registered?') }} <a href="{{ route('login') }}" class="link">{{ __('Log in') }}</a></x-slot:footer>
</x-auth-card>
@endsection
