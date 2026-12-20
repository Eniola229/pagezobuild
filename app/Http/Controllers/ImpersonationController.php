<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Hosts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Admin "sign in as customer". One-time token, two minutes, always in the audit log. */
class ImpersonationController extends Controller
{
    public function start(Request $request, string $token)
    {
        $data = Cache::pull('impersonate.'.$token);
        abort_unless($data, 404);

        $user = User::findOrFail($data['user_id']);
        abort_if($user->isSuspended(), 403, 'This customer is suspended.');

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('impersonated_by', $data['admin_label']);

        AuditLogger::log('customer.impersonation_started', $user, [], [], 'Opened by '.$data['admin_label']);

        return redirect()->route('app.dashboard');
    }

    public function exit(Request $request)
    {
        $user = $request->user('web');
        if ($user && $request->session()->has('impersonated_by')) {
            AuditLogger::log('customer.impersonation_ended', $user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(Hosts::adminUrl('customers'));
    }
}
