<?php

namespace App\Modules\Rewards\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * POST /rating-reward — retired. Rating the app gives nothing any more: a reward
 * for a store rating breaks App Store (3.2.2, 5.6.1) and Google Play rules on
 * incentivised reviews. Share and referral rewards are not ratings and stay.
 *
 * The endpoint stays because released builds (iOS 7, Android 6) still call it
 * after requestReview(). They parse only `claimed` as a boolean and ignore its
 * value, so the honest `false` changes nothing for them, while an error would
 * only skip their thank-you alert. Nothing is written: credits granted before
 * the retirement stay, and so does couple_rewards.rating_reward_claimed_at.
 */
final class RatingRewardController
{
    public function store(Request $request): JsonResponse
    {
        // Same 404 for a token whose user has no couple as before the
        // retirement, so released builds see the status codes they always did.
        if ($request->user()->active_couple_id === null) {
            throw new NotFoundHttpException;
        }

        return response()->json(['claimed' => false]);
    }
}
