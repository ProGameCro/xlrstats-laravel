@props(['title', 'subtitle' => null])
<div class="mx-auto max-w-md py-4 sm:py-10">
    <div class="card card-pad sm:p-8">
        <h1 class="text-2xl font-semibold">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>@endif
        <div class="mt-6">{{ $slot }}</div>
    </div>
    @isset($footer)<div class="mt-4 text-center text-sm text-muted">{{ $footer }}</div>@endisset
</div>
