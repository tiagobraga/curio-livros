<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use App\Models\Library;
use App\Models\LocalCopy;
use App\Models\User;
use App\Models\UserReading;
use App\Support\ShareHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SocialProfileController extends Controller
{
    public function show(Request $request, string $username)
    {
        $viewer = Auth::user();
        $profileUser = User::whereRaw('LOWER(username) = ?', [strtolower($username)])->firstOrFail();

        if ($profileUser->isPlaceholderQuickReader()) {
            abort(404);
        }

        $isOwner = $viewer && (int) $viewer->id === (int) $profileUser->id;
        $isFollowing = $viewer ? $viewer->isFollowing($profileUser) : false;
        $canViewContent = $profileUser->canBeViewedBy($viewer);
        $followersCount = $profileUser->followers()->count();
        $followingCount = $profileUser->following()->count();

        $tab = $request->query('tab', 'readings');
        if (!in_array($tab, ['readings', 'shelf', 'reviews'], true)) {
            $tab = 'readings';
        }

        $readings = collect();
        $groupedReadings = [
            UserReading::STATUS_READING => collect(),
            UserReading::STATUS_READ => collect(),
            UserReading::STATUS_WANT_TO_READ => collect(),
        ];
        $publicLibraries = collect();
        $shelfCopies = collect();
        $reviews = collect();
        $readingsCount = 0;
        $reviewsCount = 0;
        $shelfCount = 0;
        $viewerPendingCopyIds = [];

        if ($canViewContent) {
            $readings = UserReading::with('centralItem')
                ->where('user_id', $profileUser->id)
                ->orderByDesc('updated_at')
                ->get()
                ->filter(fn ($r) => $r->centralItem !== null)
                ->values();

            $readingsCount = $readings->count();
            $groupedReadings = [
                UserReading::STATUS_READING => $readings->where('status', UserReading::STATUS_READING)->values(),
                UserReading::STATUS_READ => $readings->where('status', UserReading::STATUS_READ)->values(),
                UserReading::STATUS_WANT_TO_READ => $readings->where('status', UserReading::STATUS_WANT_TO_READ)->values(),
            ];

            $managedIds = $profileUser->getOwnedOrManagedLibraryIds();
            if (!empty($managedIds)) {
                $publicLibraries = Library::whereIn('id', $managedIds)
                    ->where('is_active', true)
                    ->where('is_public_page', true)
                    ->get();

                if ($publicLibraries->isNotEmpty()) {
                    $shelfCopies = LocalCopy::with(['centralItem', 'library'])
                        ->whereIn('library_id', $publicLibraries->pluck('id')->all())
                        ->where('status', 'available')
                        ->orderByDesc('created_at')
                        ->get()
                        ->filter(fn ($c) => $c->centralItem !== null);
                    $shelfCount = $shelfCopies->count();
                }
            }

            if ($viewer && $shelfCopies->isNotEmpty()) {
                $viewerPendingCopyIds = $viewer->borrowRequestsSent()
                    ->where('status', 'pending')
                    ->whereIn('local_copy_id', $shelfCopies->pluck('id')->all())
                    ->pluck('local_copy_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            $reviews = BookReview::with(['centralItem', 'likes', 'comments.user'])
                ->withCount(['likes', 'comments'])
                ->where('user_id', $profileUser->id)
                ->orderByDesc('updated_at')
                ->get()
                ->filter(fn ($r) => $r->centralItem !== null)
                ->values();
            $reviewsCount = $reviews->count();
        }

        $profileUrl = route('profile.public', $profileUser->username);
        $shareText = __('Confira o perfil de leitor de :name no Biblió!', ['name' => $profileUser->name]);
        $shareLinks = ShareHelper::buildShareUrls($profileUrl, $shareText, $profileUser->name);

        return view('social.profile', compact(
            'profileUser',
            'isOwner',
            'isFollowing',
            'canViewContent',
            'followersCount',
            'followingCount',
            'tab',
            'groupedReadings',
            'publicLibraries',
            'shelfCopies',
            'reviews',
            'readingsCount',
            'reviewsCount',
            'shelfCount',
            'viewerPendingCopyIds',
            'profileUrl',
            'shareText',
            'shareLinks'
        ));
    }

    public function connections(Request $request, string $username, string $type)
    {
        $viewer = Auth::user();
        $profileUser = User::whereRaw('LOWER(username) = ?', [strtolower($username)])->firstOrFail();

        if ($profileUser->isPlaceholderQuickReader() || !$profileUser->canBeViewedBy($viewer)) {
            abort(403, __('Este perfil é privado.'));
        }

        $isFollowers = $type === 'followers';
        $connections = $isFollowers
            ? $profileUser->followers()->orderBy('name')->paginate(24)
            : $profileUser->following()->orderBy('name')->paginate(24);

        $viewerFollowingIds = $viewer
            ? $viewer->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all()
            : [];

        return view('social.connections', compact(
            'profileUser',
            'isFollowers',
            'connections',
            'viewerFollowingIds'
        ));
    }
}
