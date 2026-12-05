<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class CayanAuth
{
    /** Returns ['status' => int, 'data' => array], or null if cayan-l did not answer. */
    private function call(string $method, string $path, array $body = [], ?string $token = null, int $timeout = 60): ?array
    {
        $url = rtrim(config('services.cayan.base_url'), '/') . '/api/' . ltrim($path, '/');
        try {
            $req = Http::acceptJson()->timeout($timeout);
            if ($token) {
                $req = $req->withToken($token);
            }
            $r = $method === 'get' ? $req->get($url) : $req->post($url, $body);
        } catch (ConnectionException $e) {
            return null;
        }
        return ['status' => $r->status(), 'data' => $r->json() ?? []];
    }

    public function login(string $email, string $password): ?array
    {
        return $this->call('post', 'auth/login', ['email' => $email, 'password' => $password, 'system' => 'invoices']);
    }

    public function verifyCode(string $challenge, string $code): ?array
    {
        return $this->call('post', 'auth/verify-code', ['challenge' => $challenge, 'code' => $code]);
    }

    public function resendCode(string $challenge): ?array
    {
        return $this->call('post', 'auth/resend-code', ['challenge' => $challenge]);
    }

    public function changePassword(string $token, string $current, string $new): ?array
    {
        return $this->call('post', 'auth/change-password', ['current_password' => $current, 'new_password' => $new], $token);
    }

    public function verifyToken(string $token): ?array
    {
        return $this->call('get', 'auth/verify', [], $token, 30);
    }

    public function logout(string $token): ?array
    {
        return $this->call('post', 'auth/logout', [], $token, 15);
    }
}
