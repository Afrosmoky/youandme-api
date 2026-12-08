<?php

use App\Modules\Game\Actions\AwardPendingReferrerAction;
use App\Modules\Game\Actions\RecordReferralAction;
use App\Modules\Game\Models\Referral;
use App\Modules\Rewards\Models\CoupleDailyAdReward;
use App\Modules\Rewards\Models\CoupleReward;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Youandme\Auth\Models\User;

/*
 | Endpoint test for POST /rating-reward, retired: rating the app gives nothing
 | (store rules forbid rewarding ratings). The endpoint stays for released builds,
 | which still call it and parse {claimed: bool}; it writes nothing.
 |
 | Like the other reward tests, this reaches into Game only to assert
 | non-interference.
 */

test('POST /rating-reward answers 200 {claimed:false} and grants nothing to a new couple', function (): void {
    $user = createUserWithCouple();
    $coupleId = activeCoupleOf($user)->id;
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/rating-reward')
        ->assertOk()
        ->assertExactJson(['claimed' => false]);

    // No account row is even created: the call writes nothing at all.
    expect(CoupleReward::query()->where('couple_id', $coupleId)->exists())->toBeFalse()
        ->and(creditsOfCouple($coupleId))->toBe(0);
});

test('repeated calls keep answering {claimed:false} and the balance stays put', function (): void {
    $user = createUserWithCouple();
    $coupleId = activeCoupleOf($user)->id;
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/share-reward')->assertOk(); // +5, so there is a balance to watch

    $this->postJson('/api/v1/rating-reward')->assertOk()->assertExactJson(['claimed' => false]);
    $this->postJson('/api/v1/rating-reward')->assertOk()->assertExactJson(['claimed' => false]);

    $reward = CoupleReward::query()->where('couple_id', $coupleId)->firstOrFail();
    expect($reward->credits)->toBe(5)
        ->and($reward->rating_reward_claimed_at)->toBeNull();
});

test('a couple that claimed before the retirement keeps its credits and its stamp', function (): void {
    $user = createUserWithCouple();
    $coupleId = activeCoupleOf($user)->id;

    // State left by the old endpoint: flag stamped, 5 credits granted.
    $claimedAt = now()->subMonth()->startOfSecond();
    $account = CoupleReward::query()->create(['couple_id' => $coupleId]);
    $account->forceFill(['credits' => 5, 'rating_reward_claimed_at' => $claimedAt])->save();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/rating-reward')->assertOk()->assertExactJson(['claimed' => false]);

    $account->refresh();
    expect($account->credits)->toBe(5)
        ->and($account->rating_reward_claimed_at->equalTo($claimedAt))->toBeTrue();
});

test('POST /rating-reward requires authentication', function (): void {
    $this->postJson('/api/v1/rating-reward')->assertUnauthorized();
});

test('POST /rating-reward returns 404 for a user with no couple', function (): void {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/rating-reward')->assertNotFound();
});

test('the retired rating reward touches no other bonus or game state', function (): void {
    $user = createUserWithCouple();
    $couple = activeCoupleOf($user);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/rating-reward')->assertOk();

    expect(CoupleReward::query()->where('couple_id', $couple->id)->exists())->toBeFalse()
        ->and(CoupleDailyAdReward::query()->where('couple_id', $couple->id)->count())->toBe(0)
        ->and(Referral::count())->toBe(0)
        ->and($couple->gameSessions()->count())->toBe(0)
        ->and(DB::table('couple_question_likes')->where('couple_id', $couple->id)->count())->toBe(0);

    $couple->refresh();
    expect($couple->streak_current)->toBe(0)
        ->and($couple->streak_longest)->toBe(0)
        ->and($couple->last_daily_answered_on)->toBeNull();
});

test('share still grants its credits after a rating call', function (): void {
    $user = createUserWithCouple();
    $coupleId = activeCoupleOf($user)->id;
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/rating-reward')->assertOk();
    $this->postJson('/api/v1/share-reward')->assertOk()->assertExactJson(['claimed' => true]);

    expect(creditsOfCouple($coupleId))->toBe(5);
});

test('a referral still credits the referrer, and rating adds nothing to it', function (): void {
    $referrer = createUserWithCouple();
    $coupleId = activeCoupleOf($referrer)->id;
    $referred = createUserWithCouple();
    RecordReferralAction::run($referrer->id, $referred->id);
    // The referrer's half is paid on the referred user's first app open.
    AwardPendingReferrerAction::run($referred->id);
    $afterReferral = creditsOfCouple($coupleId);
    Sanctum::actingAs($referrer);

    $this->postJson('/api/v1/rating-reward')->assertOk();

    expect($afterReferral)->toBe(5)
        ->and(creditsOfCouple($coupleId))->toBe($afterReferral);
});
