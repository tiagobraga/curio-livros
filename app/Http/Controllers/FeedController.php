<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SocialFeedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeedController extends Controller
{
    public function __construct(
        protected SocialFeedService $feedService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $scope = in_array($request->query('scope'), ['following', 'community'], true)
            ? $request->query('scope')
            : 'following';

        $followingIds = $user->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        $followingCount = count($followingIds);

        $feedItems = $this->feedService->buildFeed($user, $scope, 25);

        $suggestedReaders = User::query()
            ->whereRaw("LOWER(email) NOT LIKE '%@local.biblio.invalid'")
            ->where('profile_visibility', 'public')
            ->whereNotNull('username')
            ->whereNotIn('id', array_merge($followingIds, [(int) $user->id]))
            ->withCount(['readings', 'reviews'])
            ->take(5)
            ->get();

        return view('social.feed', compact(
            'scope',
            'feedItems',
            'followingCount',
            'suggestedReaders'
        ));
    }
}
