<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccommodationOsHandoff;
use App\Models\User;
use App\Services\AccommodationOs\SharingAccommodationOwner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccommodationOsHandoffController extends Controller
{
    public function __construct(private readonly SharingAccommodationOwner $owners) {}

    public function start(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->owners->allows($user)) {
            return response()->json([
                'message' => 'Only sharing accommodation owners can open Accommodation OS.',
            ], 403);
        }

        $ticket = Str::random(64);

        AccommodationOsHandoff::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $ticket),
            'expires_at' => now()->addSeconds((int) config('accommodation_os.ticket_ttl_seconds', 120)),
        ]);

        $osUrl = (string) config('accommodation_os.url');

        return response()->json([
            'redirect_url' => $osUrl.'/auth/classifieds/callback?ticket='.urlencode($ticket),
        ]);
    }

    public function consume(Request $request): JsonResponse
    {
        $this->assertSharedSecret($request);

        $data = $request->validate([
            'ticket' => ['required', 'string', 'size:64'],
        ]);

        $handoff = AccommodationOsHandoff::query()
            ->where('token_hash', hash('sha256', $data['ticket']))
            ->first();

        if ($handoff === null || $handoff->consumed_at !== null || $handoff->expires_at->isPast()) {
            return response()->json(['message' => 'This Accommodation OS sign-in link is no longer valid.'], 401);
        }

        $handoff->forceFill(['consumed_at' => now()])->save();

        $user = $handoff->user;

        if (! $user instanceof User || ! $this->owners->allows($user)) {
            return response()->json([
                'message' => 'Only sharing accommodation owners can open Accommodation OS.',
            ], 403);
        }

        return response()->json(['user' => $this->owners->identity($user)]);
    }

    public function verify(Request $request): JsonResponse
    {
        $this->assertSharedSecret($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower($credentials['email'])])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if (! $this->owners->allows($user)) {
            return response()->json([
                'message' => 'Only sharing accommodation owners can open Accommodation OS.',
            ], 403);
        }

        return response()->json(['user' => $this->owners->identity($user)]);
    }

    private function assertSharedSecret(Request $request): void
    {
        $expected = (string) config('accommodation_os.shared_secret');
        $provided = (string) $request->header('X-Accommodation-OS-Secret', '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(401, 'Accommodation OS is not authorized to verify classified accounts.');
        }
    }
}
