<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Service;

class HomeController extends Controller
{
    public function index()
    {
        $services = Service::where('is_active', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        $realReviews = Review::visible()
            ->with('service')
            ->inRandomOrder()
            ->take(3)
            ->get();

        if ($realReviews->isNotEmpty()) {
            $testimonials = $realReviews->map(fn (Review $review) => [
                'name' => $review->customer_name,
                'service' => $review->service?->name,
                'rating' => $review->rating,
                'text' => $review->comment,
            ])->all();
            $isSampleTestimonials = false;
        } else {
            $testimonials = collect(config('testimonials.items', []))
                ->shuffle()
                ->take(3)
                ->values()
                ->all();
            $isSampleTestimonials = (bool) config('testimonials.is_sample', true);
        }

        return view('home', [
            'services' => $services,
            'testimonials' => $testimonials,
            'isSampleTestimonials' => $isSampleTestimonials,
        ]);
    }
}