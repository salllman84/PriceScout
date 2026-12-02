<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Widgets\DashboardWidgetRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Resolves and renders role-authorized dashboard widgets polymorphically.
 */
class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly DashboardWidgetRegistry $widgetRegistry,
    ) {}

    public function __invoke(Request $request): View
    {
        $roleProfile = $request->user()->roleProfile();

        return view('admin.dashboard', [
            'widgets' => $this->widgetRegistry->forRole($roleProfile),
            'activeRole' => $roleProfile,
        ]);
    }
}
