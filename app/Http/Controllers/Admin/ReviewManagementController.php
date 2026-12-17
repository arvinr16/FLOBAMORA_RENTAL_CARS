<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewManagementController extends Controller
{
    public function index()
    {
        $reviews = Review::with(['user', 'vehicle', 'booking'])->latest()->paginate(15);

        return view('admin.reviews', compact('reviews'));
    }

    public function update(Request $request, Review $review)
    {
        $validated = $request->validate([
            'show_on_home' => ['nullable', 'boolean'],
            'is_approved' => ['nullable', 'boolean'],
            'admin_reply' => ['nullable', 'string', 'max:1000'],
        ]);

        $review->update([
            'show_on_home' => $request->boolean('show_on_home'),
            'is_approved' => $request->boolean('is_approved', true),
            'admin_reply' => $validated['admin_reply'] ?? $review->admin_reply,
        ]);

        $review->vehicle?->recalculateRating();

        return back()->with('success', 'Moderasi & balasan ulasan berhasil disimpan.');
    }
}
