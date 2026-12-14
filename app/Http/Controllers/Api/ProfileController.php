<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile.
     *
     * GET /api/profile
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->profilePayload($request->user(), withPosts: true),
        ]);
    }

    /**
     * Display a user's profile by user id.
     *
     * GET /api/profile/{id}
     */
    public function showById(string $id): JsonResponse
    {
        $user = User::query()->find($id);

        if (! $user) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->profilePayload($user),
        ]);
    }

    /**
     * Display another user's public profile.
     *
     * GET /api/users/{user:username} (route lama, tetap dipertahankan)
     */
    public function showUser(User $user): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->profilePayload($user, withPosts: true),
        ]);
    }

    /**
     * Create / fill the authenticated user's profile row.
     *
     * POST /api/profile
     *
     * Catatan: profiles.user_id unik (1:1) dan User::booted() sudah membuat
     * baris profiles kosong saat user dibuat. Karena itu endpoint ini memakai
     * updateOrCreate(): 201 bila baris profil benar-benar baru dibuat,
     * 200 bila hanya mengisi/memperbarui baris auto-create yang sudah ada.
     * Menerima field tabel profiles (bio, location, profile_pic, header_pic)
     * dan field tabel users (name, username, email) — semua `sometimes`,
     * jadi boleh hanya mengisi sebagian field.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            ...$this->userUpdateRules((int) $request->user()->id),
            ...$this->profileRules(),
        ]);

        $profile = $this->applyProfileUpdate($request->user(), $validated);
        $created = $profile->wasRecentlyCreated;

        return response()->json([
            'status' => 'success',
            'message' => $created ? 'Profile created successfully' : 'Profile filled successfully',
            'data' => $this->profilePayload($request->user()->fresh()),
        ], $created ? 201 : 200);
    }

    /**
     * Update the authenticated user's profile.
     *
     * PUT|PATCH /api/profile (route lama, tetap dipertahankan)
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            ...$this->userUpdateRules((int) $user->id),
            ...$this->profileRules(),
        ]);

        $this->applyProfileUpdate($user, $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'data' => $this->profilePayload($user->fresh()),
        ]);
    }

    /**
     * Update a user's profile by user id (hanya pemiliknya).
     *
     * PUT|PATCH /api/profile/{id}
     */
    public function updateById(Request $request, string $id): JsonResponse
    {
        $user = User::query()->find($id);

        if (! $user) {
            return $this->notFound();
        }

        if ((int) $request->user()->id !== (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            ...$this->userUpdateRules((int) $user->id),
            ...$this->profileRules(),
        ]);

        $this->applyProfileUpdate($user, $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'data' => $this->profilePayload($user->fresh()),
        ]);
    }

    /**
     * Delete a user's profile data by deleting the user account (hanya pemiliknya).
     *
     * DELETE /api/profile/{id}
     *
     * profiles.user_id ber-FK cascadeOnDelete, jadi baris profil ikut terhapus
     * bersama akun user. Menghapus baris profiles saja tidak dipakai sebagai
     * perilaku utama karena relasi 1:1 akan tampak seperti profil hilang lalu
     * dibuat ulang oleh updateOrCreate berikutnya.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = User::query()->find($id);

        if (! $user) {
            return $this->notFound();
        }

        if ((int) $request->user()->id !== (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Profile deleted successfully',
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function userUpdateRules(int $ignoreId): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique(User::class)->ignore($ignoreId),
            ],
            'email' => [
                'sometimes',
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($ignoreId),
            ],
        ];
    }

    /**
     * Rules untuk kolom tabel profiles (bio text, location string(100),
     * profile_pic & header_pic string URL, bukan upload file).
     *
     * @return array<string, array<int, mixed>>
     */
    private function profileRules(): array
    {
        return [
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:100'],
            'profile_pic' => ['sometimes', 'nullable', 'string', 'max:255'],
            'header_pic' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Terapkan field users + profiles dalam satu update.
     */
    private function applyProfileUpdate(User $user, array $validated): \App\Models\Profile
    {
        $user->fill(Arr::only($validated, ['name', 'username', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user->profile()->updateOrCreate(
            [],
            Arr::only($validated, ['bio', 'location', 'profile_pic', 'header_pic'])
        );
    }

    /**
     * User beserta relasi profile ($with di model) + jumlah posts/followers/following.
     * Response lama show/showUser juga memuat relasi posts; showById tidak.
     */
    private function profilePayload(User $user, bool $withPosts = false): User
    {
        $fresh = $user->fresh() ?? $user;

        $fresh->loadCount(['posts', 'followers', 'following'])->load('profile');

        if ($withPosts) {
            $fresh->load('posts');
        }

        return $fresh;
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'User not found',
        ], 404);
    }
}
