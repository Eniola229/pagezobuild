<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'stats' => [
                'Customers' => User::count(),
                'New this week' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'Suspended customers' => User::where('status', 'suspended')->count(),
                'Admins' => Admin::where('status', 'active')->count(),
            ],
        ]);
    }
}
