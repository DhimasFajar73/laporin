<?php

namespace App\Http\Controllers;

use App\Models\WebPushSubscription;
use App\Services\Notifications\PushDeviceService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WebPushController extends Controller
{
    public function index(Request $request)
    {
        $subscriptions = $request->user()
            ->webPushSubscriptions()
            ->orderBy('id')
            ->get(['id', 'content_encoding', 'user_agent', 'created_at']);

        return response()->json([
            'ok' => true,
            'subscriptions' => $subscriptions,
        ]);
    }

    public function store(Request $request, PushDeviceService $pushDevice)
    {
        $user = $request->user();

        $validated = $request->validate([
            'endpoint' => [
                'required',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $parts = is_string($value) ? parse_url($value) : false;
                    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                    $host = strtolower((string) ($parts['host'] ?? ''));

                    if (
                        !is_array($parts)
                        || $host === ''
                        || !in_array($scheme, ['https', 'http'], true)
                        || ($scheme === 'http' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true))
                        || filter_var($value, FILTER_VALIDATE_URL) === false
                    ) {
                        $fail('Endpoint Web Push tidak valid.');
                    }
                },
            ],
            'keys.p256dh' => ['required', 'string', 'min:8', 'max:255', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
            'keys.auth' => ['required', 'string', 'min:8', 'max:255', 'regex:/^[A-Za-z0-9_-]+={0,2}$/'],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ], [
            'endpoint.required' => 'Endpoint Web Push wajib diisi.',
            'endpoint.max' => 'Endpoint Web Push terlalu panjang.',
            'keys.p256dh.*' => 'Kunci p256dh subscription tidak valid.',
            'keys.auth.*' => 'Kunci auth subscription tidak valid.',
            'contentEncoding.in' => 'Content encoding Web Push tidak didukung.',
        ]);

        $endpoint = trim($validated['endpoint']);
        $endpointHash = hash('sha256', $endpoint);
        $p256dh = $validated['keys']['p256dh'];
        $auth = $validated['keys']['auth'];
        $contentEncoding = $validated['contentEncoding'] ?? 'aes128gcm';

        $existing = WebPushSubscription::query()
            ->where('endpoint_hash', $endpointHash)
            ->first();

        if ($existing && (int) $existing->id_user !== (int) $user->id_user) {
            abort(403, 'Subscription perangkat ini milik akun lain.');
        }

        $attributes = [
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
            'content_encoding' => $contentEncoding,
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ];

        if ($existing) {
            $existing->update($attributes);
            $subscription = $existing->fresh();
            $created = false;
        } else {
            $subscription = WebPushSubscription::create(array_merge($attributes, [
                'id_user' => $user->id_user,
                'endpoint_hash' => $endpointHash,
            ]));
            $created = true;
        }

        $pushDevice->remember($endpointHash);

        return response()->json([
            'ok' => true,
            'id' => $subscription->id,
            'created' => $created,
            'message' => $created
                ? 'Perangkat berhasil diaktifkan untuk Web Push.'
                : 'Subscription perangkat berhasil diperbarui.',
        ], $created ? 201 : 200);
    }

    public function destroy(Request $request, int $subscription)
    {
        $record = WebPushSubscription::query()
            ->where('id_user', $request->user()->id_user)
            ->whereKey($subscription)
            ->first();

        if (!$record) {
            return response()->json([
                'ok' => false,
                'message' => 'Perangkat tidak ditemukan.',
            ], 404);
        }

        $record->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Notifikasi Web Push untuk perangkat tersebut dinonaktifkan.',
        ]);
    }
}
