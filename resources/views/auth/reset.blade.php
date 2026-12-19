@extends('layouts.app', ['title' => __('New password')])

@section('content')
<x-auth-card :title="__('New password')" :subtitle="__('For :name', ['name' => $user->username])">
    <form method="post" action="{{ request()->fullUrl() }}" class="space-y-4">
        @csrf
        <x-field name="password" type="password" :label="__('New password')" required autofocus autocomplete="new-password" :hint="__('At least 8 characters.')" />
        <x-field name="password_confirmation" type="password" :label="__('Repeat password')" required autocomplete="new-password" />
        <button class="btn btn-lime w-full">{{ __('Save password') }}</button>
    </form>
</x-auth-card>
@endsection
