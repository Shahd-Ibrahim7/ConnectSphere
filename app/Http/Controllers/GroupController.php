<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\User;
use App\Services\PostService;
use App\Support\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.communities', ['groups' => Group::withCount('memberships')
            ->withExists(['memberships as joined' => fn ($q) => $q->where('user_id', $request->user()->id)])->latest('id')->get()]);
    }

    public function show(Request $request, Group $group)
    {
        $role = $group->memberships()->where('user_id', $request->user()->id)->toBase()->value('role');

        return view('pages.community-show', [
            'group' => $group, 'role' => $role,
            // Outsiders of a private group must not learn who belongs to it.
            'members' => $role || $group->getRawOriginal('privacy') === 'public'
                ? $group->memberships()->with('user.profile')->orderBy('role')->orderBy('id')->get() : collect(),
            'rules' => $group->hasMany(\App\Models\GroupRule::class)->orderBy('position')->pluck('body'),
            // Posts are members-only.
            'posts' => $role ? $group->hasMany(\App\Models\Post::class)->with(['user.profile', 'images', 'group'])
                ->withCount(['reactions', 'comments', 'sharedBy'])->latest()->limit(30)->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $group = DB::transaction(function () use ($request, $data) {
            $slug = Str::slug($data['name']) ?: 'group';
            while (Group::where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }
            $group = Group::create(collect($data)->except('rules')->all() + ['slug' => $slug, 'cover_path' => 'images/covers/cover1.svg', 'created_by' => $request->user()->id]);
            $group->memberships()->create(['user_id' => $request->user()->id, 'role' => 'admin']);

            return $group;
        });

        return redirect()->route('communities.show', $group->slug);
    }

    public function update(Request $request, Group $group)
    {
        Gate::authorize('manage', $group);
        $data = $this->validated($request, $group);
        DB::transaction(function () use ($group, $data) {
            $group->update(collect($data)->except('rules')->all());
            $rules = $group->hasMany(\App\Models\GroupRule::class);
            $rules->delete();
            foreach (collect(preg_split('/\R/', $data['rules'] ?? ''))->map(fn ($r) => Str::limit(trim($r), 250, ''))->filter()->take(10)->values() as $i => $body) {
                $rules->create(['position' => $i + 1, 'body' => $body]);
            }
        });

        return back();
    }

    public function join(Request $request, Group $group)
    {
        abort_if($group->getRawOriginal('privacy') === 'private', 403, 'An admin has to add you to a private group.');
        $group->memberships()->firstOrCreate(['user_id' => $request->user()->id], ['role' => 'member']);

        return back();
    }

    public function leave(Request $request, Group $group)
    {
        $this->change($group, $request->user()->id, null);

        return back();
    }

    public function addMember(Request $request, Group $group)
    {
        Gate::authorize('manage', $group);
        $name = $request->validate(['username' => ['required', 'exists:users,username']])['username'];
        $id = User::where('username', $name)->value('id');
        if (in_array($id, $request->user()->hiddenIds())) {
            throw ValidationException::withMessages(['username' => 'This user cannot be added.']);
        }
        $group->memberships()->firstOrCreate(['user_id' => $id], ['role' => 'member']);

        return back();
    }

    public function updateMember(Request $request, Group $group, User $user)
    {
        Gate::authorize('manage', $group);
        $this->change($group, $user->id, $request->validate(['role' => ['required', 'in:admin,member,remove']])['role']);

        return back();
    }

    public function post(\App\Http\Requests\StorePostRequest $request, Group $group, PostService $posts)
    {
        abort_unless($group->memberships()->where('user_id', $request->user()->id)->exists(), 403);
        $posts->create($request->user(), ['group_id' => $group->id] + $request->validated(), $request->file('image'));

        return back();
    }

    /** Sets a role, or removes the member (null / remove). A group always keeps one admin. */
    private function change(Group $group, int $userId, ?string $role): void
    {
        DB::transaction(function () use ($group, $userId, $role) {
            $admins = $group->memberships()->where('role', 'admin')->lockForUpdate()->pluck('user_id');
            if ($role !== 'admin' && $admins->count() === 1 && $admins->first() === $userId) {
                throw ValidationException::withMessages(['member' => 'Make someone else an admin first.']);
            }
            $row = $group->memberships()->where('user_id', $userId);
            in_array($role, [null, 'remove']) ? $row->delete() : $row->update(['role' => $role]);
        });
    }

    private function validated(Request $request, ?Group $group = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('groups')->ignore($group)],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'in:tech,creative,lifestyle'],
            'privacy' => ['required', 'in:public,private'],
            'rules' => ['nullable', 'string', 'max:3000'],
        ]);
    }
}
