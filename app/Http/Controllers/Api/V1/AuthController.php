<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const DUMMY_HASH = '$2y$12$abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUVWXYZ01234';
    private const MAX_DEVICES = 5;
    private const TOKEN_DAYS = 30;

    private function fail(string $message, string $code, int $status = 401, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code] + $extra, $status);
    }

    private function log(?int $customerId, ?string $code, ?string $ip, ?string $device, bool $ok, string $reason): void
    {
        DB::table('app_login_logs')->insert([
            'customer_id' => $customerId, 'code' => $code ? mb_substr($code, 0, 32) : null, 'ip' => $ip,
            'device_id' => $device, 'success' => $ok, 'reason' => $reason, 'created_at' => now(),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $d = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'max:100'],
            'device_id' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:20'],
            'fcm_token' => ['nullable', 'string', 'max:300'],
        ]);

        $code = trim($d['code']);
        if (ctype_digit($code) && strlen($code) < 4) {
            $code = str_pad($code, 4, '0', STR_PAD_LEFT);
        }
        $ip = (string) $request->ip();

        $keys = [
            ['app-login:ci:' . Str::lower($code) . '|' . $ip, 5, 900],
            ['app-login:c:' . Str::lower($code), 10, 3600],
            ['app-login:ip:' . $ip, 30, 3600],
        ];
        foreach ($keys as [$k, $max]) {
            if (RateLimiter::tooManyAttempts($k, $max)) {
                $this->log(null, $code, $ip, $d['device_id'], false, 'locked');
                return $this->fail('Onek bar chesta hoyeche. Kichukkhon pore try koro.', 'too_many_attempts', 429, ['retry_after' => RateLimiter::availableIn($k)]);
            }
        }

        $c = Customer::where('customer_code', $code)->first();

        $storedHash = ($c && $c->portal_password)
            ? $c->portal_password
            : ($c ? Hash::make((string) config('app_api.default_password', 'TechCity123')) : self::DUMMY_HASH);

        $ok = $c ? Hash::check($d['password'], $storedHash) : Hash::check($d['password'], self::DUMMY_HASH);

        if (! $c || ! $ok || $c->status === 'disconnected') {
            foreach ($keys as [$k, , $decay]) {
                RateLimiter::hit($k, $decay);
            }
            $this->log($c?->id, $code, $ip, $d['device_id'], false, 'bad_credentials');
            return $this->fail('Code ba password thik nai.', 'invalid_credentials');
        }

        if (! $c->portal_password && $ok) {
            DB::table('customers')->where('id', $c->id)->update([
                'portal_password' => Hash::make($d['password']),
                'must_change_password' => true,
            ]);
            $c->must_change_password = true;
        }

        RateLimiter::clear($keys[0][0]);
        $this->log($c->id, $code, $ip, $d['device_id'], true, 'ok');

        return $this->issue($c, $d, $ip);
    }

    private function issue(Customer $c, array $d, string $ip): JsonResponse
    {
        $expires = now()->addDays(self::TOKEN_DAYS);

        $plain = DB::transaction(function () use ($c, $d, $ip, $expires) {
            $same = DB::table('app_devices')->where('customer_id', $c->id)->where('device_id', $d['device_id'])->first();
            if ($same && $same->token_id) {
                $c->tokens()->where('id', $same->token_id)->delete();
            }

            $others = DB::table('app_devices')->where('customer_id', $c->id)->where('device_id', '!=', $d['device_id'])->orderBy('last_used_at')->get();
            while ($others->count() >= self::MAX_DEVICES) {
                $old = $others->shift();
                $c->tokens()->where('id', $old->token_id)->delete();
                DB::table('app_devices')->where('id', $old->id)->delete();
            }

            $t = $c->createToken('app:' . $d['device_id'], ['customer'], $expires);

            DB::table('app_devices')->updateOrInsert(
                ['customer_id' => $c->id, 'device_id' => $d['device_id']],
                [
                    'token_id' => $t->accessToken->id, 'device_name' => $d['device_name'] ?? null, 'platform' => 'android',
                    'app_version' => $d['app_version'] ?? null, 'fcm_token' => $d['fcm_token'] ?? ($same->fcm_token ?? null),
                    'last_ip' => $ip, 'last_used_at' => now(), 'updated_at' => now(), 'created_at' => $same->created_at ?? now(),
                ]
            );
            DB::table('customers')->where('id', $c->id)->update(['app_last_login_at' => now()]);

            return $t->plainTextToken;
        });

        return response()->json(['data' => [
            'token' => $plain, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String(),
            'must_change_password' => (bool) $c->must_change_password,
            'customer' => new CustomerResource($c->load('package')),
        ]]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $cur = $c->currentAccessToken();
        $dev = DB::table('app_devices')->where('customer_id', $c->id)->where('token_id', $cur->id)->first();
        if (! $dev) {
            return $this->fail('Session shesh. Abar login koro.', 'unauthenticated');
        }

        $expires = now()->addDays(self::TOKEN_DAYS);
        $new = $c->createToken('app:' . $dev->device_id, ['customer'], $expires);
        DB::table('app_devices')->where('id', $dev->id)->update([
            'token_id' => $new->accessToken->id, 'last_used_at' => now(), 'last_ip' => $request->ip(), 'updated_at' => now(),
        ]);
        $cur->delete();

        return response()->json(['data' => ['token' => $new->plainTextToken, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String()]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $cur = $c->currentAccessToken();
        DB::table('app_devices')->where('customer_id', $c->id)->where('token_id', $cur->id)->delete();
        $cur->delete();

        return response()->json(['data' => ['message' => 'Logout hoyeche.']]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $key = 'app-pw:' . $c->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->fail('Onek bar vul hoyeche. Kichukkhon pore try koro.', 'too_many_attempts', 429, ['retry_after' => RateLimiter::availableIn($key)]);
        }

        $d = $request->validate([
            'current_password' => ['required', 'string', 'max:100'],
            'new_password' => ['required', 'string', 'min:8', 'max:100', 'different:current_password'],
        ]);

        $effectiveHash = $c->portal_password ?: Hash::make((string) config('app_api.default_password', 'TechCity123'));
        if (! Hash::check($d['current_password'], $effectiveHash)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['current_password' => ['Ager password thik na.']]);
        }

        $n = $d['new_password'];
        $same = array_filter([Str::lower((string) $c->customer_code), Str::lower((string) $c->phone), Str::lower((string) $c->pppoe_username)]);
        if (! preg_match('/[A-Za-z]/', $n) || ! preg_match('/\d/', $n) || in_array(Str::lower($n), $same, true)) {
            throw ValidationException::withMessages(['new_password' => ['Password e letter ar number dui-i lagbe, ar code/phone/ID er moto hobe na.']]);
        }

        $cur = $c->currentAccessToken()->id;
        DB::transaction(function () use ($c, $n, $cur) {
            DB::table('customers')->where('id', $c->id)->update(['portal_password' => Hash::make($n), 'must_change_password' => false]);
            $c->tokens()->where('id', '!=', $cur)->delete();
            DB::table('app_devices')->where('customer_id', $c->id)->where('token_id', '!=', $cur)->delete();
        });
        RateLimiter::clear($key);

        return response()->json(['data' => ['message' => 'Password bodlano hoyeche. Onno device logout hoye geche.']]);
    }

    public function devices(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $cur = (int) $c->currentAccessToken()->id;

        $rows = DB::table('app_devices')->where('customer_id', $c->id)->orderByDesc('last_used_at')->get()->map(fn ($d) => [
            'id' => $d->id, 'name' => $d->device_name, 'platform' => $d->platform, 'app_version' => $d->app_version,
            'last_used_at' => $d->last_used_at ? Carbon::parse($d->last_used_at)->toIso8601String() : null,
            'last_ip' => $d->last_ip ? preg_replace('/\.\d+\.\d+$/', '.*.*', $d->last_ip) : null,
            'current' => (int) $d->token_id === $cur,
        ]);

        return response()->json(['data' => $rows]);
    }

    public function revokeDevice(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $dev = DB::table('app_devices')->where('customer_id', $c->id)->where('id', $id)->first();
        if (! $dev) {
            return $this->fail('Device paoa jayni.', 'not_found', 404);
        }

        $c->tokens()->where('id', $dev->token_id)->delete();
        DB::table('app_devices')->where('id', $id)->delete();

        return response()->json(['data' => ['message' => 'Device logout kora hoyeche.']]);
    }

    public function fcm(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $d = $request->validate(['fcm_token' => ['required', 'string', 'max:300']]);
        DB::table('app_devices')->where('customer_id', $c->id)->where('token_id', $c->currentAccessToken()->id)
            ->update(['fcm_token' => $d['fcm_token'], 'updated_at' => now()]);

        return response()->json(['data' => ['message' => 'OK']]);
    }
}
