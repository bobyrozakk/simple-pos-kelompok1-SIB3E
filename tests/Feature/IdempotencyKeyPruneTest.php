<?php

namespace Tests\Feature;

use App\Models\IdempotencyKey;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyKeyPruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_idempotency_keys_are_pruned_while_recent_keys_remain(): void
    {
        $user = User::factory()->create();
        $now = now()->copy();

        Carbon::setTestNow($now->copy()->subHours(25));
        $oldKey = IdempotencyKey::create([
            'user_id' => $user->id,
            'key' => 'old-key',
            'request_hash' => hash('sha256', 'old'),
            'response_status' => 201,
            'response_body' => '{"data":{"id":1}}',
        ]);

        Carbon::setTestNow($now->copy()->subHours(2));
        $recentKey = IdempotencyKey::create([
            'user_id' => $user->id,
            'key' => 'recent-key',
            'request_hash' => hash('sha256', 'recent'),
            'response_status' => 201,
            'response_body' => '{"data":{"id":2}}',
        ]);

        Carbon::setTestNow($now);

        $this->artisan('model:prune')->assertSuccessful();

        Carbon::setTestNow();

        $this->assertDatabaseMissing('idempotency_keys', ['id' => $oldKey->id]);
        $this->assertDatabaseHas('idempotency_keys', ['id' => $recentKey->id]);
    }
}
