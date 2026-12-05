<?php

namespace App\Http\Middleware;

use App\Http\Controllers\LoginController;
use App\Services\CayanAuth;
use Closure;
use Illuminate\Http\Request;

class RequireCayanLogin
{
    public function handle(Request $request, Closure $next)
    {
        $token = session('cayan_token');
        if (! $token) {
            return redirect('/login');
        }

        // Re-check with cayan-l every 10 minutes so revoked or changed accounts are cut off
        $checkedAt = (int) session('cayan_checked_at', 0);
        if (time() - $checkedAt > 600) {
            $res = app(CayanAuth::class)->verifyToken($token);

            if ($res === null) {
                // cayan-l did not answer: carry on for up to an hour after the last good check
                if (time() - $checkedAt > 3600) {
                    return $this->signOut('We could not confirm your sign-in. Please sign in again.');
                }
            } elseif ($res['status'] === 401) {
                return $this->signOut('Your session ended. Please sign in again.');
            } elseif ($res['status'] === 200) {
                $user = $res['data']['user'] ?? null;
                if (is_array($user)) {
                    if (isset($user['systems']) && ! in_array('invoices', (array) $user['systems'], true)) {
                        return $this->signOut('Your access to the invoice system was removed.');
                    }
                    session(['cayan_user' => array_merge((array) session('cayan_user', []), LoginController::slim($user))]);
                }
                session(['cayan_checked_at' => time()]);
            }
        }

        // A temporary password must be replaced before anything else
        if (session('cayan_user.must_change_password') && ! $request->is('change-password', 'logout')) {
            return redirect('/change-password');
        }

        return $next($request);
    }

    private function signOut(string $message)
    {
        session()->flush();
        return redirect('/login')->with('error', $message);
    }
}
