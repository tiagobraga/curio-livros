<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowController extends Controller
{
    public function toggle(Request $request, User $user)
    {
        $viewer = Auth::user();

        if ($user->isPlaceholderQuickReader()) {
            abort(404);
        }

        if ((int) $viewer->id === (int) $user->id) {
            if ($request->wantsJson()) {
                return response()->json(['error' => __('Você não pode seguir a si mesmo.')], 422);
            }

            return redirect()->back()->with('error', __('Você não pode seguir a si mesmo.'));
        }

        $isFollowing = $viewer->following()->where('users.id', $user->id)->exists();

        if ($isFollowing) {
            $viewer->following()->detach($user->id);
            $followingNow = false;
            $message = __('Você deixou de seguir :name.', ['name' => $user->name]);
        } else {
            $viewer->following()->syncWithoutDetaching([$user->id]);
            $followingNow = true;
            $message = __('Agora você segue :name!', ['name' => $user->name]);

            $actorUrl = $viewer->username ? route('profile.public', $viewer->username) : null;
            UserNotification::notify(
                $user->id,
                $viewer->id,
                'new_follower',
                __(':name começou a seguir você', ['name' => $viewer->name]),
                null,
                $actorUrl
            );
        }

        $followersCount = $user->followers()->count();

        if ($request->wantsJson()) {
            return response()->json([
                'following' => $followingNow,
                'followers_count' => $followersCount,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
