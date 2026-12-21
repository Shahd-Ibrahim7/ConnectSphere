@props(['group'])
<article data-filter-item="groups" data-category="{{ $group['category'] }}" data-text="{{ strtolower($group['name']) }}" class="group overflow-hidden rounded-2xl border border-line bg-card transition hover:-translate-y-0.5 hover:border-accent/50">
    <a href="{{ route('communities.show', $group['slug']) }}" class="block h-28 overflow-hidden"><img src="{{ asset('images/covers/'.$group['cover']) }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105"></a>
    <div class="p-4">
        <a href="{{ route('communities.show', $group['slug']) }}" class="block truncate text-lg font-semibold text-ink hover:text-accent-light">{{ $group['name'] }}</a>
        <p class="mt-0.5 text-[13px] text-mute">{{ number_format($group['members']) }} members · {{ ucfirst($group['category']) }}</p>
        <p class="mt-2 line-clamp-2 text-sm text-soft">{{ $group['about'] }}</p>
        <button type="button" data-join data-on="{{ $group['joined'] ? 'true' : 'false' }}" class="mt-4 h-10 w-full rounded-full text-sm font-semibold transition bg-brand text-white hover:bg-brand-hover data-[on=true]:border data-[on=true]:border-line data-[on=true]:bg-elevated data-[on=true]:text-soft">{{ $group['joined'] ? 'Joined' : 'Join group' }}</button>
    </div>
</article>
