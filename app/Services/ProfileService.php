<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProfileService
{
    public function update(User $user, array $data, ?UploadedFile $avatar = null, ?UploadedFile $cover = null, bool $removeAvatar = false): User
    {
        $profile = $user->profile()->firstOrCreate([]);
        $newFiles = [];
        $oldFiles = [];

        try {
            DB::transaction(function () use ($user, $profile, $data, $avatar, $cover, $removeAvatar, &$newFiles, &$oldFiles) {
                $user->update(['name' => $data['name']]);

                $fields = [
                    'bio' => $this->nullable($data['bio'] ?? null),
                    'location' => $this->nullable($data['location'] ?? null),
                    'job_title' => $this->nullable($data['job_title'] ?? null),
                    'website' => $this->nullable($data['website'] ?? null),
                    'birth_date' => $this->nullable($data['birth_date'] ?? null),
                ];

                if ($avatar) {
                    $oldFiles[] = $profile->avatar_path;
                    $fields['avatar_path'] = $newFiles[] = PostService::URL_PREFIX.$avatar->store('avatars', 'public');
                } elseif ($removeAvatar) {
                    $oldFiles[] = $profile->avatar_path;
                    $fields['avatar_path'] = null;
                }
                if ($cover) {
                    $oldFiles[] = $profile->cover_path;
                    $fields['cover_path'] = $newFiles[] = PostService::URL_PREFIX.$cover->store('covers', 'public');
                }

                $profile->update($fields);
            });
        } catch (Throwable $e) {
            array_map($this->deleteFile(...), $newFiles);
            throw $e;
        }

        array_map($this->deleteFile(...), $oldFiles);

        return $user->fresh('profile');
    }

    private function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, PostService::URL_PREFIX)) {
            Storage::disk('public')->delete(Str::after($path, PostService::URL_PREFIX));
        }
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
