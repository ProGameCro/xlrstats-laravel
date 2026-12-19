@extends('layouts.app', ['title' => __('Terms of service')])

@section('content')
@php $org = $xlr->option('tos_organisation') ?: config('app.name'); $country = $xlr->option('tos_country'); @endphp
<article class="card card-pad mx-auto max-w-3xl space-y-4 text-sm leading-relaxed sm:p-8">
    <h1 class="text-2xl font-semibold">{{ __('Terms of service') }}</h1>
    <p>{{ __('These terms apply to the use of this statistics website, run by :org.', ['org' => $org]) }}</p>
    <h2 class="pt-2 text-lg font-semibold">{{ __('Your account') }}</h2>
    <p>{{ __('You need an e-mail address to register. We use it only to run your account (confirmation and password reset mails) and never sell or share it. You can ask an administrator to delete your account at any time.') }}</p>
    <h2 class="pt-2 text-lg font-semibold">{{ __('Statistics') }}</h2>
    <p>{{ __('The statistics are collected automatically on our game servers. Player names and game statistics are public. Administrators may hide players or change names that break the server rules.') }}</p>
    <h2 class="pt-2 text-lg font-semibold">{{ __('Behaviour') }}</h2>
    <p>{{ __('Do not use offensive names or profile details and do not try to abuse the website. Accounts that do may be disabled.') }}</p>
    <h2 class="pt-2 text-lg font-semibold">{{ __('Cookies') }}</h2>
    <p>{{ __('This website only uses the cookies it needs to work: a session cookie that keeps you logged in and a security cookie that protects the forms. It does not use tracking cookies.') }}</p>
    @if ($country)
        <p class="text-muted">{{ __('These terms are governed by the law of :country.', ['country' => $country]) }}</p>
    @endif
</article>
@endsection
