<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TtsMessage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controlador del panel de Super Admin.
 */
class AdminController extends Controller
{
    public function index()
    {
        $totalUsers = User::where('role', 'user')->count();
        $proUsers = User::whereHas('subscriptions', fn($q) => $q->where('stripe_status', 'active'))->count();
        $totalMessages = TtsMessage::count();
        $todayMessages = TtsMessage::whereDate('created_at', today())->count();

        $monthlyActivity = TtsMessage::selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'proUsers',
            'totalMessages',
            'todayMessages',
            'monthlyActivity'
        ));
    }

    public function users(Request $request)
    {
        $users = User::with(['streamSettings', 'subscriptions'])
            ->where('role', 'user')
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function promoteToPro(User $user): RedirectResponse
    {
        $user->subscriptions()->updateOrCreate(
            ['type' => 'default'],
            [
                'stripe_id' => 'manual_' . $user->id,
                'stripe_status' => 'active',
                'stripe_price' => 'price_manual',
                'quantity' => 1,
                'trial_ends_at' => null,
                'ends_at' => null,
            ]
        );

        return back()->with('success', "Usuario {$user->name} promovido a Pro correctamente.");
    }

    public function demoteToFree(User $user): RedirectResponse
    {
        $user->subscriptions()->where('type', 'default')->delete();

        return back()->with('success', "Usuario {$user->name} degradado a Free.");
    }
}
