<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $filter = (string) $request->query('filter', '');

        $query = Review::with(['booking', 'service'])->latest('id');

        if ($filter === 'visible') {
            $query->where('is_visible', true);
        } elseif ($filter === 'hidden') {
            $query->where('is_visible', false);
        }

        $stats = [
            'total' => Review::count(),
            'visible' => Review::where('is_visible', true)->count(),
            'hidden' => Review::where('is_visible', false)->count(),
            'average' => round((float) Review::avg('rating'), 1),
        ];

        return view('admin.reviews.index', [
            'reviews' => $query->paginate(10)->withQueryString(),
            'filter' => $filter,
            'stats' => $stats,
        ]);
    }

    public function toggle(Review $review)
    {
        $review->forceFill(['is_visible' => ! $review->is_visible])->save();

        return back()->with(
            'success',
            $review->is_visible
                ? 'Ulasan ditampilkan kembali di beranda.'
                : 'Ulasan disembunyikan dari beranda.'
        );
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}