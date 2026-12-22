<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BorrowRequest;
use App\Models\CentralItem;
use App\Models\PersonalApiToken;
use App\Models\ReadingClub;
use App\Models\User;
use App\Models\UserReading;
use App\Services\BookCatalogService;
use App\Services\SocialFeedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SocialApiController extends Controller
{
    public function __construct(
        protected SocialFeedService $feedService,
        protected BookCatalogService $bookCatalogService
    ) {}

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $issued = PersonalApiToken::issueFor($user, $credentials['device_name'] ?? 'mobile');

        return response()->json([
            'token' => $issued['plain_text_token'],
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->attributes->get('api_token');
        if ($token instanceof PersonalApiToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $this->formatUser($user),
            'stats' => [
                'readings_count' => $user->readings()->count(),
                'followers_count' => $user->followers()->count(),
                'following_count' => $user->following()->count(),
                'unread_notifications' => $user->unreadNotificationsCount(),
            ],
        ]);
    }

    public function feed(Request $request)
    {
        $user = $request->user();
        $scope = in_array($request->query('scope'), ['following', 'community'], true)
            ? $request->query('scope')
            : 'following';

        $items = $this->feedService->buildFeed($user, $scope, 25)->map(function ($entry) {
            return [
                'type' => $entry->type,
                'timestamp' => $entry->timestamp?->toIso8601String(),
                'user' => [
                    'id' => $entry->user->id,
                    'name' => $entry->user->name,
                    'username' => $entry->user->username,
                    'avatar_url' => $entry->user->avatar_url,
                ],
                'book' => [
                    'id' => $entry->book->id,
                    'title' => $entry->book->title,
                    'author' => $entry->book->metadata['author'] ?? null,
                    'cover_url' => $entry->book->metadata['cover_url'] ?? null,
                ],
                'review' => $entry->review ? [
                    'id' => $entry->review->id,
                    'rating' => (int) $entry->review->rating,
                    'comment' => $entry->review->comment,
                    'likes_count' => (int) ($entry->review->likes_count ?? $entry->review->likes->count()),
                    'comments_count' => (int) ($entry->review->comments_count ?? $entry->review->comments->count()),
                ] : null,
                'reading' => $entry->reading ? [
                    'status' => $entry->reading->status,
                    'source' => $entry->reading->source,
                    'source_label' => $entry->reading->source_label,
                ] : null,
                'library' => $entry->library ? [
                    'id' => $entry->library->id,
                    'name' => $entry->library->name,
                    'share_code' => $entry->library->share_code,
                ] : null,
            ];
        })->values();

        return response()->json(['scope' => $scope, 'data' => $items]);
    }

    public function explore(Request $request)
    {
        $trending = CentralItem::withCount(['readings', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->get()
            ->sortByDesc(fn ($b) => ($b->readings_count * 2) + ($b->reviews_count * 3))
            ->take(10)
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->metadata['author'] ?? null,
                'cover_url' => $b->metadata['cover_url'] ?? null,
                'readings_count' => (int) $b->readings_count,
                'reviews_count' => (int) $b->reviews_count,
                'avg_rating' => $b->reviews_avg_rating !== null ? round((float) $b->reviews_avg_rating, 1) : null,
            ])
            ->values();

        return response()->json(['trending_books' => $trending]);
    }

    public function readings(Request $request)
    {
        $readings = UserReading::with('centralItem')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn ($r) => $r->centralItem !== null)
            ->map(fn ($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'source' => $r->source,
                'source_label' => $r->sourceLabel(),
                'source_note' => $r->source_note,
                'finished_at' => $r->finished_at?->toDateString(),
                'book' => [
                    'id' => $r->centralItem->id,
                    'title' => $r->centralItem->title,
                    'author' => $r->centralItem->metadata['author'] ?? null,
                    'cover_url' => $r->centralItem->metadata['cover_url'] ?? null,
                ],
            ])
            ->values();

        return response()->json(['data' => $readings]);
    }

    public function storeReading(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'central_item_id' => 'nullable|integer|exists:central_items,id',
            'title' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:30',
            'status' => 'required|in:want_to_read,reading,read',
            'source' => 'nullable|in:borrowed,external_library,digital,own,other',
            'source_note' => 'nullable|string|max:140',
            'rating' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $res = $this->bookCatalogService->findOrCreateCentralItem(
            $validated,
            null,
            $user,
            !empty($validated['central_item_id']) ? (int) $validated['central_item_id'] : null,
            false
        );
        $item = $res['item'];

        $reading = UserReading::updateOrCreate(
            ['user_id' => $user->id, 'central_item_id' => $item->id],
            [
                'status' => $validated['status'],
                'source' => $validated['source'] ?? UserReading::SOURCE_BORROWED,
                'source_note' => isset($validated['source_note']) ? trim($validated['source_note']) ?: null : null,
                'finished_at' => $validated['status'] === UserReading::STATUS_READ ? now()->toDateString() : null,
            ]
        );

        $sanitized = $this->bookCatalogService->sanitizeReviewComment($validated['comment'] ?? null);
        if (!empty($validated['rating']) || $sanitized !== null) {
            $this->bookCatalogService->upsertBookReview($user, $item->id, (int) ($validated['rating'] ?? 5), $sanitized);
        }

        return response()->json([
            'id' => $reading->id,
            'central_item_id' => $item->id,
            'status' => $reading->status,
            'source' => $reading->source,
        ], 201);
    }

    public function clubs(Request $request)
    {
        $user = $request->user();
        $myIds = $user->readingClubs()->pluck('reading_clubs.id')->all();

        $clubs = ReadingClub::with(['currentBook:id,title', 'owner:id,name,username'])
            ->withCount('members')
            ->where(function ($q) use ($myIds) {
                $q->where('visibility', 'public');
                if (!empty($myIds)) {
                    $q->orWhereIn('id', $myIds);
                }
            })
            ->orderByDesc('members_count')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'visibility' => $c->visibility,
                'members_count' => (int) $c->members_count,
                'is_member' => in_array($c->id, $myIds, true),
                'current_book' => $c->currentBook ? ['id' => $c->currentBook->id, 'title' => $c->currentBook->title] : null,
            ]);

        return response()->json(['data' => $clubs]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $list = $user->notificationsInbox()->with('actor:id,name,username')->latest()->take(30)->get()->map(fn ($n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'body' => $n->body,
            'url' => $n->url,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'unread_count' => $user->unreadNotificationsCount(),
            'data' => $list,
        ]);
    }

    public function markAllNotificationsRead(Request $request)
    {
        $request->user()->notificationsInbox()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    public function borrowRequests(Request $request)
    {
        $user = $request->user();
        $staffIds = $user->getStaffLibraryIds();

        $received = !empty($staffIds)
            ? BorrowRequest::with(['localCopy.centralItem:id,title', 'library:id,name', 'requester:id,name,username'])
                ->whereIn('library_id', $staffIds)->latest()->take(30)->get()
            : collect();

        $sent = BorrowRequest::with(['localCopy.centralItem:id,title', 'library:id,name'])
            ->where('requester_id', $user->id)->latest()->take(30)->get();

        return response()->json([
            'received' => $received,
            'sent' => $sent,
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'reading_bio' => $user->reading_bio,
            'profile_visibility' => $user->profile_visibility ?: 'public',
        ];
    }
}
