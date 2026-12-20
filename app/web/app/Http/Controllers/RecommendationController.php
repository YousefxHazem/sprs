<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecommendationController extends Controller
{
    public function update(Request $request, Recommendation $recommendation)
    {
        Gate::authorize('act-on-recommendation', $recommendation);
        $data = $request->validate([
            'status' => ['required', 'in:done,dismissed,open'],
            'completion_note' => ['nullable', 'string', 'max:255', 'required_if:status,dismissed'],
        ], ['completion_note.required_if' => 'Give a short reason when dismissing a recommendation.']);

        $old = $recommendation->status;
        $recommendation->update([
            'status' => $data['status'],
            'completion_note' => $data['completion_note'] ?? null,
            'completed_by' => $data['status'] === 'open' ? null : $request->user()->id,
            'completed_at' => $data['status'] === 'open' ? null : now(),
        ]);
        AuditLog::record('recommendation.'.$data['status'], $recommendation, ['from' => $old, 'note' => $data['completion_note'] ?? null]);

        $msg = ['done' => 'Marked as done.', 'dismissed' => 'Recommendation dismissed.', 'open' => 'Recommendation reopened.'][$data['status']];

        return back()->with('status', $msg.' '.$recommendation->title.'.');
    }
}
