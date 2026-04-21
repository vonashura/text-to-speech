<?php

namespace App\Http\Controllers;

use App\Models\TtsMessage;
use App\Models\User;
use App\Models\StreamSettings;
use Illuminate\Http\Request;

/**
 * Controlador del Dashboard principal del streamer.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('streamSettings');
        $settings = $user->streamSettings;

        $todayTotal = TtsMessage::where('user_id', $user->id)->whereDate('created_at', today())->count();
        $todayProcessed = TtsMessage::where('user_id', $user->id)->whereDate('created_at', today())->where('status', 'processed')->count();

        $weeklyActivity = TtsMessage::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw("DATE(created_at) as date, COUNT(*) as count")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('dashboard', compact(
            'user',
            'settings',
            'todayTotal',
            'todayProcessed',
            'weeklyActivity',
        ));
    }
}
