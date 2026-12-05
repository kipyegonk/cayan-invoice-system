<?php

namespace App\Http\Controllers;

use App\Services\CayanAuth;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public static function slim(array $u): array
    {
        return array_intersect_key($u, array_flip(['id', 'name', 'email', 'role', 'permissions', 'systems', 'must_change_password']));
    }

    public function showLogin()
    {
        if (session('cayan_token')) {
            return redirect('/invoices');
        }
        session()->forget(['tf_challenge', 'tf_hint']);
        return view('auth.login');
    }

    public function login(Request $request, CayanAuth $auth)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $res = $auth->login($data['email'], $data['password']);

        if ($res === null) {
            return back()->withInput(['email' => $data['email']])
                ->with('error', 'Could not reach the sign-in service. It may be waking up, so please try again in a minute.');
        }
        $d = $res['data'];

        if ($res['status'] === 200 && ! empty($d['two_factor'])) {
            session(['tf_challenge' => $d['challenge'], 'tf_hint' => $d['email_hint'] ?? '']);
            return redirect('/login/code');
        }
        if ($res['status'] === 200 && ! empty($d['token'])) {
            return $this->startSession($d);
        }

        $message = match (true) {
            $res['status'] === 401 => 'Incorrect email or password.',
            $res['status'] === 429 => 'Too many attempts. Please wait a minute and try again.',
            default => $d['error'] ?? $d['message'] ?? 'Sign-in failed. Please try again.',
        };
        return back()->withInput(['email' => $data['email']])->with('error', $message);
    }

    public function showCode()
    {
        if (! session('tf_challenge')) {
            return redirect('/login');
        }
        return view('auth.code', ['hint' => session('tf_hint')]);
    }

    public function verifyCode(Request $request, CayanAuth $auth)
    {
        $data = $request->validate(['code' => 'required|digits:6']);
        $challenge = session('tf_challenge');
        if (! $challenge) {
            return redirect('/login');
        }

        $res = $auth->verifyCode($challenge, $data['code']);
        if ($res === null) {
            return back()->with('error', 'Could not reach the sign-in service. Please try again.');
        }
        $d = $res['data'];

        if ($res['status'] === 200 && ! empty($d['token'])) {
            return $this->startSession($d);
        }

        $message = $d['error'] ?? $d['message'] ?? 'Could not verify the code.';
        if (stripos($message, 'sign in again') !== false) {
            session()->forget(['tf_challenge', 'tf_hint']);
            return redirect('/login')->with('error', $message);
        }
        return back()->with('error', $message);
    }

    public function resendCode(CayanAuth $auth)
    {
        $challenge = session('tf_challenge');
        if (! $challenge) {
            return redirect('/login');
        }

        $res = $auth->resendCode($challenge);
        if ($res === null) {
            return back()->with('error', 'Could not reach the sign-in service. Please try again.');
        }
        if ($res['status'] === 200) {
            return back()->with('success', 'A new code was sent.');
        }

        $message = $res['data']['error'] ?? $res['data']['message'] ?? 'Could not resend the code.';
        if (stripos($message, 'sign in again') !== false) {
            session()->forget(['tf_challenge', 'tf_hint']);
            return redirect('/login')->with('error', $message);
        }
        return back()->with('error', $message);
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request, CayanAuth $auth)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:10|confirmed|different:current_password',
        ]);

        $res = $auth->changePassword(session('cayan_token'), $data['current_password'], $data['new_password']);
        if ($res === null) {
            return back()->with('error', 'Could not reach the sign-in service. Please try again.');
        }
        if ($res['status'] === 200 && ! empty($res['data']['success'])) {
            session(['cayan_user' => array_merge((array) session('cayan_user', []), ['must_change_password' => false])]);
            return redirect('/invoices');
        }
        return back()->with('error', $res['data']['error'] ?? $res['data']['message'] ?? 'Could not change the password.');
    }

    public function logout(CayanAuth $auth)
    {
        if ($token = session('cayan_token')) {
            $auth->logout($token);
        }
        session()->flush();
        return redirect('/login')->with('success', 'You have been signed out.');
    }

    private function startSession(array $d)
    {
        session()->regenerate();
        session([
            'cayan_token'      => $d['token'],
            'cayan_user'       => self::slim((array) ($d['user'] ?? [])),
            'cayan_checked_at' => time(),
        ]);
        session()->forget(['tf_challenge', 'tf_hint']);

        return session('cayan_user.must_change_password') ? redirect('/change-password') : redirect('/invoices');
    }
}
