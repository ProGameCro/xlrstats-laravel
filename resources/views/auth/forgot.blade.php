@extends('layouts.app', ['title' => __('Forgot password')])

@section('content')
<x-auth-card :title="__('Forgot password')" :subtitle="__('We will mail you a link to choose a new one.')">
    <form method="post" action="{{ route('password.request') }}" class="space-y-4">
        @csrf
        <x-field name="email" type="email" :label="__('E-mail')" required autofocus autocomplete="email" />
        <x-turnstile form="reset" />
        <button class="btn btn-lime w-full">{{ __('Send link') }}</button>
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="link">{{ __('Back to log in') }}</a></x-slot:footer>
</x-auth-card>
@endsection
