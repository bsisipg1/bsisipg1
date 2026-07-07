<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LocationRating;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(): Response
    {
        $reviews = LocationRating::query()
            ->whereHas('user', fn ($userQuery) => $userQuery->where('role', UserRole::AppUser))
            ->with([
                'user:id,name,profile_photo',
                'location:id,name,category,image',
            ])
            ->latest()
            ->get()
            ->map(fn (LocationRating $rating) => $this->formatReview($rating))
            ->values()
            ->all();

        $locationOptions = collect($reviews)
            ->pluck('location')
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn (array $location) => [
                'id' => $location['id'],
                'name' => $location['name'],
            ])
            ->all();

        return Inertia::render('admin/Reviews', [
            'reviews' => $reviews,
            'locationOptions' => $locationOptions,
        ]);
    }

    public function show(LocationRating $rating): Response|HttpResponse
    {
        $rating->load([
            'user:id,name,email,profile_photo,role',
            'location:id,name,category,image,description,latitude,longitude',
        ]);

        if ($rating->user?->role !== UserRole::AppUser) {
            abort(404);
        }

        return Inertia::render('admin/reviews/Show', [
            'review' => $this->formatReview($rating, detailed: true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReview(LocationRating $rating, bool $detailed = false): array
    {
        $review = $rating->toAdminApiArray();
        $review['location'] = [
            'id' => $rating->location->id,
            'name' => $rating->location->name,
            'category_label' => $rating->location->category->label(),
            'image_url' => $rating->location->image_url,
        ];

        if ($detailed) {
            $review['updated_at'] = $rating->updated_at?->format('M j, Y');
            $review['user']['email'] = $rating->user->email;
            $review['location']['description'] = $rating->location->description;
            $review['location']['latitude'] = (float) $rating->location->latitude;
            $review['location']['longitude'] = (float) $rating->location->longitude;
        }

        return $review;
    }
}
