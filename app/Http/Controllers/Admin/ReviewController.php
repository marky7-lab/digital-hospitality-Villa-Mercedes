<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $statuses = [
            'all' => 'All feedback',
            'pending' => 'Awaiting review',
            'published' => 'Published',
            'private' => 'Private',
            'unpublished' => 'Unpublished',
        ];
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) && isset($statuses[$requestedStatus]) ? $requestedStatus : 'all';
        $reviews = GuestReview::with('user', 'reservation.facility');

        match ($status) {
            'published' => $reviews->published(),
            'private' => $reviews->where('public_consent', false),
            'pending', 'unpublished' => $reviews->where('is_published', false)
                ->where(fn ($query) => $query->whereNull('public_consent')->orWhere('public_consent', true))
                ->where('moderated_at', $status === 'pending' ? '=' : '!=', null),
            default => $reviews,
        };

        return view('admin.reviews.index', [
            'reviews' => $reviews
                ->orderByRaw('CASE WHEN is_published = false AND moderated_at IS NULL AND (public_consent IS NULL OR public_consent = true) THEN 0 ELSE 1 END')
                ->latest()->orderByDesc('id')->paginate(20)->appends($status === 'all' ? [] : ['status' => $status]),
            'statuses' => $statuses,
            'status' => $status,
        ]);
    }

    public function update(Request $request, GuestReview $review)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['publish', 'unpublish'])], 'reason' => ['nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($request, $review, $data) {
            $locked = GuestReview::whereKey($review->id)->lockForUpdate()->firstOrFail();
            if ($data['action'] === 'publish' && $locked->public_consent === false) {
                throw ValidationException::withMessages(['action' => 'This customer chose private feedback.']);
            }
            if ($data['action'] === 'unpublish' && blank($data['reason'] ?? null)) {
                throw ValidationException::withMessages(["reason.{$locked->id}" => 'Record the privacy, spam, or abuse reason. A low rating is not a removal reason.']);
            }
            $published = $data['action'] === 'publish';
            $locked->update(['is_published' => $published, 'published_at' => $published ? now() : $locked->published_at,
                'moderated_at' => now(), 'moderated_by' => $request->user()->id, 'moderation_reason' => $data['reason'] ?? null]);
            activity()->performedOn($locked)->causedBy($request->user())->event('guest_review_moderated')->withProperties($data)->log('Review visibility updated; original rating and comment retained.');
        }, 5);
        return back()->with('success', $data['action'] === 'publish' ? 'Review published.' : 'Review unpublished.');
    }
}
