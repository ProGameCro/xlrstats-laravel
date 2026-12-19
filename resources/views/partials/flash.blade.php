@if (session('status'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-lime/30 bg-lime/10 px-4 py-3 text-sm text-head" role="status">
        <x-icon name="shield" :size="16" class="mt-0.5 text-lime" /> <span>{{ session('status') }}</span>
    </div>
@endif
@php $general = collect($errors->getBag('default')->getMessages())->only(['test', 'mail', 'claim'])->flatten(); @endphp
@foreach ($general as $message)
    <div class="mb-5 rounded-xl border border-hot/40 bg-hot/10 px-4 py-3 text-sm text-head" role="alert">{{ $message }}</div>
@endforeach
