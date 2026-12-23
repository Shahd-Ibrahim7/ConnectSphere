@props(['group'])
@php $g = ['slug' => $group->slug, 'name' => $group->name, 'about' => $group->description, 'category' => $group->getRawOriginal('category'), 'cover' => $group->cover_path ?? 'images/covers/cover1.svg', 'members' => $group->memberships_count, 'joined' => $group->joined]; @endphp
<article data-filter-item="groups" data-category="{{ $g['category'] }}" data-text="{{ strtolower($g['name']) }}" class="group overflow-hidden rounded-2xl border border-line bg-card transition hover:-translate-y-0.5 hover:border-accent/50">
    <a href="{{ route('communities.show', $g['slug']) }}" class="block h-28 overflow-hidden"><img src="{{ asset($g['cover']) }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105"></a>
    <div class="p-4">
        <a href="{{ route('communities.show', $g['slug']) }}" class="block truncate text-lg font-semibold text-ink hover:text-accent-light">{{ $g['name'] }}</a>
        <p class="mt-0.5 text-[13px] text-mute">{{ number_format($g['members']) }} members · {{ ucfirst($g['category']) }}</p>
        <p class="mt-2 line-clamp-2 text-sm text-soft">{{ $g['about'] }}</p>
        <a href="{{ route('communities.show', $g['slug']) }}" class="mt-4 grid h-10 w-full place-items-center rounded-full bg-brand text-sm font-semibold text-white transition hover:bg-brand-hover">{{ $g['joined'] ? 'Joined · Open' : 'View group' }}</a>
    </div>
</article>
