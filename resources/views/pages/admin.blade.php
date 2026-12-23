@extends('layouts.app')
@section('title', 'Admin')

@section('content')
<h1 class="text-2xl font-bold text-ink">Admin dashboard</h1>
<div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
    @foreach ($stats as $label => $n)<x-card><p class="text-sm text-mute">{{ $label }}</p><p class="text-2xl font-bold text-ink">{{ $n }}</p></x-card>@endforeach
</div>
<x-card><h2 class="mb-3 text-lg font-semibold text-ink">Reports</h2>
    @forelse ($reports as $r)
        <div class="border-t border-line py-3 text-sm text-soft">
            <p><b class="text-ink">{{ $r->target }}</b> by {{ '@'.$r->username }} · {{ $r->status }} · {{ $r->action }}</p>
            <p>{{ $r->reason }}</p>
            @if ($r->post_id)<a class="text-accent" href="{{ route('posts.show', $r->post_id) }}">View post</a>@endif
            @if ($r->comment_id)<p class="text-mute">“{{ \App\Models\Comment::find($r->comment_id)?->body }}”</p>@endif
            @if ($r->status === 'pending')
                <form method="POST" action="{{ route('admin.reports', $r->id) }}" class="mt-2 flex gap-4 font-semibold">@csrf
                    @foreach (['resolve' => 'Resolve', 'dismiss' => 'Dismiss', 'remove' => 'Remove content', 'disable' => 'Disable account'] as $v => $l)
                        @if ($v !== 'remove' || $r->target !== 'user')<button name="decision" value="{{ $v }}" class="hover:text-accent">{{ $l }}</button>@endif
                    @endforeach
                </form>
            @endif
        </div>
    @empty
        <p class="text-soft">No reports.</p>
    @endforelse
</x-card>
<x-card><h2 class="mb-3 text-lg font-semibold text-ink">Users</h2>
    @foreach ($users as $u)
        <form method="POST" action="{{ route('admin.users', $u->id) }}" class="flex justify-between border-t border-line py-2 text-sm text-soft">@csrf
            <span>{{ $u->name }} · {{ '@'.$u->username }} · {{ $u->is_active ? 'active' : 'disabled' }}</span>
            @unless ($u->isAdmin())<button class="font-semibold text-accent">{{ $u->is_active ? 'Disable' : 'Enable' }}</button>@endunless
        </form>
    @endforeach
    {{ $users->links() }}
</x-card>
@endsection
