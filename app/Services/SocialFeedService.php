<?php

namespace App\Services;

use App\Models\BookReview;
use App\Models\Library;
use App\Models\LocalCopy;
use App\Models\User;
use App\Models\UserReading;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SocialFeedService
{
    /**
     * Build a normalized, privacy-safe social reading feed.
     * NEVER exposes user_readings.source_note or placeholder @local.biblio.invalid accounts.
     */
    public function buildFeed(User $viewer, string $scope = 'following', int $limit = 25): Collection
    {
        $followingIds = $viewer->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all();

        if ($scope === 'following') {
            $visibleAuthorIds = array_values(array_unique(array_merge($followingIds, [(int) $viewer->id])));
        } else {
            $publicIds = User::query()
                ->whereRaw("LOWER(email) NOT LIKE '%@local.biblio.invalid'")
                ->where('profile_visibility', 'public')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $visibleAuthorIds = array_values(array_unique(array_merge($publicIds, $followingIds, [(int) $viewer->id])));
        }

        if (empty($visibleAuthorIds)) {
            return collect();
        }

        $items = collect();
        $reviewPairs = [];

        // 1. Reviews (with likes and comments)
        $reviews = BookReview::with(['user', 'centralItem', 'likes', 'comments.user'])
            ->withCount(['likes', 'comments'])
            ->whereIn('user_id', $visibleAuthorIds)
            ->orderByDesc('updated_at')
            ->take($limit)
            ->get()
            ->filter(fn ($r) => $r->user && !$r->user->isPlaceholderQuickReader() && $r->centralItem);

        foreach ($reviews as $review) {
            $dayKey = $review->user_id . '-' . $review->central_item_id . '-' . $review->updated_at?->toDateString();
            $reviewPairs[$dayKey] = true;

            $items->push((object) [
                'type' => 'review',
                'timestamp' => $review->updated_at ?? $review->created_at,
                'user' => $review->user,
                'book' => $review->centralItem,
                'review' => $review,
                'reading' => null,
                'copy' => null,
                'library' => null,
                'source_label' => null,
            ]);
        }

        // 2. Readings (source_note intentionally omitted from feed objects!)
        $readings = UserReading::with(['user', 'centralItem'])
            ->whereIn('user_id', $visibleAuthorIds)
            ->orderByDesc('updated_at')
            ->take($limit)
            ->get()
            ->filter(fn ($r) => $r->user && !$r->user->isPlaceholderQuickReader() && $r->centralItem);

        foreach ($readings as $reading) {
            $dayKey = $reading->user_id . '-' . $reading->central_item_id . '-' . $reading->updated_at?->toDateString();
            if (isset($reviewPairs[$dayKey])) {
                continue;
            }

            $items->push((object) [
                'type' => 'reading',
                'timestamp' => $reading->updated_at ?? $reading->created_at,
                'user' => $reading->user,
                'book' => $reading->centralItem,
                'review' => null,
                'reading' => (object) [
                    'id' => $reading->id,
                    'status' => $reading->status,
                    'source' => $reading->source,
                    'source_label' => $reading->sourceLabel(),
                    'finished_at' => $reading->finished_at,
                ],
                'copy' => null,
                'library' => null,
                'source_label' => $reading->sourceLabel(),
            ]);
        }

        // 3. New shelf additions on public libraries owned/managed by visible authors
        $publicLibraries = Library::where('is_active', true)
            ->where('is_public_page', true)
            ->get();

        $libraryOwnerMap = [];
        foreach ($publicLibraries as $lib) {
            if ($lib->owner_id && in_array((int) $lib->owner_id, $visibleAuthorIds, true)) {
                $libraryOwnerMap[$lib->id] = (int) $lib->owner_id;
            }
        }

        if ($publicLibraries->isNotEmpty()) {
            $pivotManagers = DB::table('library_user')
                ->whereIn('library_id', $publicLibraries->pluck('id')->all())
                ->where('role', 'manager')
                ->whereIn('user_id', $visibleAuthorIds)
                ->get(['library_id', 'user_id']);

            foreach ($pivotManagers as $pm) {
                if (!isset($libraryOwnerMap[$pm->library_id])) {
                    $libraryOwnerMap[$pm->library_id] = (int) $pm->user_id;
                }
            }
        }

        if (!empty($libraryOwnerMap)) {
            $ownerUsers = User::whereIn('id', array_values(array_unique(array_values($libraryOwnerMap))))->get()->keyBy('id');
            $copies = LocalCopy::with(['centralItem', 'library'])
                ->whereIn('library_id', array_keys($libraryOwnerMap))
                ->where('status', 'available')
                ->orderByDesc('created_at')
                ->take(min($limit, 15))
                ->get()
                ->filter(fn ($c) => $c->centralItem && $c->library);

            foreach ($copies as $copy) {
                $actor = $ownerUsers->get($libraryOwnerMap[$copy->library_id] ?? null);
                if (!$actor || $actor->isPlaceholderQuickReader()) {
                    continue;
                }

                $items->push((object) [
                    'type' => 'shelf_add',
                    'timestamp' => $copy->created_at,
                    'user' => $actor,
                    'book' => $copy->centralItem,
                    'review' => null,
                    'reading' => null,
                    'copy' => $copy,
                    'library' => $copy->library,
                    'source_label' => null,
                ]);
            }
        }

        return $items
            ->sortByDesc(fn ($entry) => $entry->timestamp?->getTimestamp() ?? 0)
            ->take($limit)
            ->values();
    }
}
