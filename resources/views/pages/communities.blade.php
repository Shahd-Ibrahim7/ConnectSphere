@extends('layouts.app')
@section('title', 'Communities')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="text-2xl font-bold text-ink">Communities</h1><p class="mt-1 text-soft">Find groups around the things you care about.</p></div>
    <x-button icon="plus" data-modal-open="new-group">Create group</x-button>
</div>

<div class="relative"><x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mute" />
    <input type="search" data-live-filter="groups" placeholder="Search communities…" aria-label="Search communities" class="h-12 w-full rounded-2xl border border-line bg-card pl-12 pr-4 text-[15px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20"></div>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="no-scrollbar flex gap-2 overflow-x-auto" data-filter-group="groups">
        @foreach (['all' => 'All', 'tech' => 'Tech', 'creative' => 'Creative', 'lifestyle' => 'Lifestyle'] as $k => $l)
            <button type="button" data-filter="{{ $k }}" data-active="{{ $k === 'all' ? 'true' : 'false' }}" class="shrink-0 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">{{ $l }}</button>
        @endforeach
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($groups as $g)<x-group-card :group="$g" />@endforeach
</div>
<p data-filter-empty="groups" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">No communities match. Try another keyword or create your own.</p>

<div id="new-group" @if ($errors->any()) data-autoopen @endif class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Create group">
    <div data-modal-close class="absolute inset-0"></div>
    <form method="POST" action="{{ route('communities.store') }}" class="fade-in relative w-full max-w-md rounded-2xl border border-line bg-card p-6 shadow-2xl">
        <div class="mb-5 flex items-center justify-between"><h2 class="text-xl font-semibold text-ink">Create a group</h2><button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Close"><x-icon name="x" /></button></div>
        <div class="space-y-4">@csrf
<input name="name" required maxlength="100" placeholder="Group name" value="{{ old('name') }}" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">
<textarea name="description" required rows="3" placeholder="What is it about?" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">{{ old('description') }}</textarea>
<select name="category" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">@foreach (['tech', 'creative', 'lifestyle'] as $o)<option value="{{ $o }}" @selected(old('category') === $o)>{{ ucfirst($o) }}</option>@endforeach</select>
<select name="privacy" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">@foreach (['public', 'private'] as $o)<option value="{{ $o }}" @selected(old('privacy') === $o)>{{ ucfirst($o) }}</option>@endforeach</select>
@foreach ($errors->all() as $e)<p class="text-sm text-error">{{ $e }}</p>@endforeach
</div>
        <div class="mt-6 flex justify-end gap-2"><x-button variant="ghost" data-modal-close>Cancel</x-button><x-button type="submit">Create group</x-button></div>
    </form>
</div>
@endsection
