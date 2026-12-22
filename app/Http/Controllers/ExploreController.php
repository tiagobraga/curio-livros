<?php

namespace App\Http\Controllers;

use App\Models\CentralItem;
use App\Models\ReadingClub;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExploreController extends Controller
{
    public function index(Request $request)
    {
        $viewer = Auth::user();
        $q = trim((string) $request->query('q', ''));
        $isPgsql = DB::getDriverName() === 'pgsql';

        $followingIds = $viewer->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all();

        $matchingBooks = collect();
        $matchingReaders = collect();

        if ($q !== '') {
            $booksQuery = CentralItem::query()
                ->withCount(['readings', 'reviews'])
                ->withAvg('reviews', 'rating');

            if ($isPgsql) {
                $booksQuery->where(function ($sub) use ($q) {
                    $sub->whereRaw('unaccent(title) ILIKE unaccent(?)', ["%{$q}%"])
                        ->orWhereRaw("unaccent(COALESCE(metadata->>'author', '')) ILIKE unaccent(?)", ["%{$q}%"])
                        ->orWhereRaw('isbn ILIKE ?', ["%{$q}%"]);
                });
            } else {
                $like = '%' . mb_strtolower($q) . '%';
                $booksQuery->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(json_extract(metadata, '$.author'), '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(isbn, '')) LIKE ?", [$like]);
                });
            }
            $matchingBooks = $booksQuery->limit(12)->get();

            $readersQuery = User::query()
                ->whereRaw("LOWER(email) NOT LIKE '%@local.biblio.invalid'")
                ->where('profile_visibility', '!=', 'private')
                ->whereNotNull('username')
                ->where('id', '!=', $viewer->id)
                ->withCount(['readings', 'reviews', 'followers']);

            if ($isPgsql) {
                $readersQuery->where(function ($sub) use ($q) {
                    $sub->whereRaw('unaccent(name) ILIKE unaccent(?)', ["%{$q}%"])
                        ->orWhereRaw('LOWER(username) LIKE ?', ['%' . strtolower(ltrim($q, '@')) . '%']);
                });
            } else {
                $like = '%' . mb_strtolower($q) . '%';
                $likeUser = '%' . mb_strtolower(ltrim($q, '@')) . '%';
                $readersQuery->where(function ($sub) use ($like, $likeUser) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(username) LIKE ?', [$likeUser]);
                });
            }
            $matchingReaders = $readersQuery->limit(12)->get();
        }

        // Trending books in the reader network (portable sorting in PHP on top recent candidates)
        $trendingBooks = CentralItem::query()
            ->withCount(['readings', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->get()
            ->sortByDesc(fn ($b) => ($b->readings_count * 2) + ($b->reviews_count * 3))
            ->take(8)
            ->values();

        // Suggested public readers not yet followed
        $excludeIds = array_merge($followingIds, [(int) $viewer->id]);
        $suggestedReaders = User::query()
            ->whereRaw("LOWER(email) NOT LIKE '%@local.biblio.invalid'")
            ->where('profile_visibility', 'public')
            ->whereNotNull('username')
            ->whereNotIn('id', $excludeIds)
            ->withCount(['readings', 'reviews', 'followers'])
            ->get()
            ->sortByDesc(fn ($u) => $u->readings_count + $u->reviews_count + $u->followers_count)
            ->take(8)
            ->values();

        // Open reading clubs
        $publicClubs = ReadingClub::with(['owner', 'currentBook'])
            ->withCount('members')
            ->where('visibility', 'public')
            ->orderByDesc('members_count')
            ->take(6)
            ->get();

        return view('social.explore', compact(
            'q',
            'followingIds',
            'matchingBooks',
            'matchingReaders',
            'trendingBooks',
            'suggestedReaders',
            'publicClubs'
        ));
    }
}
