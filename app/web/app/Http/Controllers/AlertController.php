<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $alerts = Alert::where('user_id', $request->user()->id)->with('enrollment.student.user', 'enrollment.course')
            ->latest()->paginate(30);

        return view('alerts.index', compact('alerts'));
    }

    public function readAll(Request $request)
    {
        Alert::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'All alerts marked as read.');
    }
}
