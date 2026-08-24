<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SevimaProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const LOOKUP_SESSION_KEY = 'admin_profile_lookup';

    private const LOOKUP_TTL_MINUTES = 10;

    public function check(Request $request): View
    {
        $request->session()->forget(self::LOOKUP_SESSION_KEY);

        return view('admin.profile.check');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka.',
        ]);

        $nim = trim($validated['nim']);

        $request->session()->put(self::LOOKUP_SESSION_KEY, [
            'nim' => $nim,
            'user_id' => (string) $request->user()->getAuthIdentifier(),
            'expires_at' => now()->addMinutes(self::LOOKUP_TTL_MINUTES)->timestamp,
        ]);

        return redirect()->route('admin.profile.show', ['nim' => $nim]);
    }

    public function show(Request $request, string $nim, SevimaProfileService $profileService): View|RedirectResponse
    {
        if (! $this->hasLookupAccess($request, $nim)) {
            return redirect()
                ->route('admin.profile.check')
                ->with('error', 'Pencarian harus dimulai dari halaman cek profil mahasiswa.');
        }

        $result = $profileService->fetchByNim($nim);
        $payload = $result['payload'];

        return view('admin.profile.show', [
            'nim' => $nim,
            'result' => $result,
            'payload' => $payload,
            'fields' => is_array($payload) ? $this->flattenPayload($payload) : [],
            'rawJson' => is_array($payload)
                ? json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                : null,
        ]);
    }

    private function hasLookupAccess(Request $request, string $nim): bool
    {
        $lookup = $request->session()->get(self::LOOKUP_SESSION_KEY);

        if (! is_array($lookup)) {
            return false;
        }

        $storedNim = (string) ($lookup['nim'] ?? '');
        $storedUserId = (string) ($lookup['user_id'] ?? '');
        $expiresAt = (int) ($lookup['expires_at'] ?? 0);
        $currentUserId = (string) $request->user()->getAuthIdentifier();

        return $storedNim !== ''
            && hash_equals($storedNim, $nim)
            && $storedUserId !== ''
            && hash_equals($storedUserId, $currentUserId)
            && $expiresAt >= now()->timestamp;
    }

    /**
     * @return array<int, array{path: string, type: string, value: string}>
     */
    private function flattenPayload(array $payload, string $prefix = ''): array
    {
        $fields = [];

        foreach ($payload as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value) && $value !== []) {
                $fields = array_merge($fields, $this->flattenPayload($value, $path));

                continue;
            }

            $fields[] = [
                'path' => $path,
                'type' => $this->valueType($value),
                'value' => $this->displayValue($value),
            ];
        }

        return $fields;
    }

    private function valueType(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'float',
            is_array($value) => 'array',
            default => 'string',
        };
    }

    private function displayValue(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => '[]',
            default => (string) $value,
        };
    }
}
