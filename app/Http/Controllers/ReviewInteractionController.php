<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use App\Models\ReviewComment;
use App\Models\ReviewLike;
use App\Models\UserNotification;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewInteractionController extends Controller
{
    public function __construct(
        protected BookCatalogService $bookCatalogService
    ) {}

    public function toggleLike(Request $request, BookReview $review)
    {
        $user = Auth::user();
        $existing = ReviewLike::where('book_review_id', $review->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            ReviewLike::create([
                'book_review_id' => $review->id,
                'user_id' => $user->id,
            ]);
            $liked = true;

            UserNotification::notify(
                $review->user_id,
                $user->id,
                'review_like',
                __(':name curtiu sua avaliação', ['name' => $user->name]),
                $review->comment ? mb_substr($review->comment, 0, 120) : null,
                route('catalog.show', $review->central_item_id) . '#reviews-section'
            );
        }

        $likesCount = $review->likes()->count();

        if ($request->wantsJson()) {
            return response()->json(['liked' => $liked, 'likes_count' => $likesCount]);
        }

        return redirect()->back();
    }

    public function storeComment(Request $request, BookReview $review)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'body' => 'required|string|max:600',
        ]);

        $sanitized = $this->bookCatalogService->sanitizeReviewComment($validated['body']);
        if ($sanitized === null) {
            return redirect()->back()->with('error', __('Escreva um comentário válido.'));
        }

        $comment = ReviewComment::create([
            'book_review_id' => $review->id,
            'user_id' => $user->id,
            'body' => $sanitized,
        ]);

        UserNotification::notify(
            $review->user_id,
            $user->id,
            'review_comment',
            __(':name respondeu à sua avaliação', ['name' => $user->name]),
            mb_substr($sanitized, 0, 140),
            route('catalog.show', $review->central_item_id) . '#reviews-section'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $comment->id,
                'body' => $comment->body,
                'user_name' => $user->name,
            ], 201);
        }

        return redirect()->back()->with('success', __('Resposta publicada!'));
    }

    public function destroyComment(Request $request, ReviewComment $comment)
    {
        $user = Auth::user();
        $parentReview = $comment->review;

        $canDelete = (int) $comment->user_id === (int) $user->id
            || ($parentReview && (int) $parentReview->user_id === (int) $user->id)
            || $user->isCurator();

        if (!$canDelete) {
            abort(403, __('Acesso negado.'));
        }

        $comment->delete();

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->back()->with('success', __('Resposta removida.'));
    }
}
