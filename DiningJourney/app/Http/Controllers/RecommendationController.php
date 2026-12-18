<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Services\RestaurantRecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function index(Request $request, RestaurantRecommendationService $restaurantRecommendationService): View
    {
        $type = $request->query('type', 'attraction');
        abort_unless(in_array($type, ['attraction', 'restaurant'], true), 404);

        $user = $request->user();

        if ($type === 'restaurant') {
            $intendedDiningAt = $this->getIntendedDiningAt($request);
            $places = $user !== null && $intendedDiningAt !== null
                ? $restaurantRecommendationService->generate($user, $intendedDiningAt)
                : collect();

            return view('recommendations.index', [
                'places' => $places,
                'type' => $type,
                'title' => 'Restaurant Recommendations',
                'personalized' => $user !== null && $intendedDiningAt !== null,
                'intendedDiningAt' => $intendedDiningAt,
                'requiresIntendedDiningTime' => $user !== null && $intendedDiningAt === null,
            ]);
        }

        $interests = collect($type === 'attraction'
            ? ($user?->travel_interests ?? [])
            : [])
            ->map(fn (string $interest): string => Str::lower($interest));

        $places = Place::query()->withFavoriteStatus($user)->where('type', $type)->get()
            ->sortByDesc(function (Place $place) use ($interests): int {
                $tags = collect($place->tags)->map(fn (string $tag): string => Str::lower($tag));
                $interestScore = $tags->intersect($interests)->count() * 10;

                return $interestScore + (int) round((float) $place->rating);
            })->take(6);

        return view('recommendations.index', [
            'places' => $places,
            'type' => $type,
            'title' => 'Attraction Recommendations',
            'personalized' => $user !== null && $interests->isNotEmpty(),
            'intendedDiningAt' => null,
            'requiresIntendedDiningTime' => false,
        ]);
    }

    public function generateRestaurant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'intended_dining_at' => ['required', 'date_format:Y-m-d\\TH:i'],
        ]);

        $intendedDiningAt = Carbon::createFromFormat(
            'Y-m-d\\TH:i',
            $data['intended_dining_at'],
            'Asia/Kuala_Lumpur',
        );

        if ($intendedDiningAt->lessThanOrEqualTo(now('Asia/Kuala_Lumpur'))) {
            return back()
                ->withErrors(['intended_dining_at' => 'Choose a future dining date and time.'])
                ->withInput();
        }

        $request->session()->put(
            'restaurant_recommendation.intended_dining_at',
            $intendedDiningAt->format('Y-m-d H:i:s'),
        );

        return redirect()->route('recommendations.index', ['type' => 'restaurant']);
    }

    private function getIntendedDiningAt(Request $request): ?Carbon
    {
        $value = $request->session()->get('restaurant_recommendation.intended_dining_at');

        return is_string($value)
            ? Carbon::createFromFormat('Y-m-d H:i:s', $value, 'Asia/Kuala_Lumpur')
            : null;
    }
}
