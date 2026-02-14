<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DecisionApiTest extends TestCase
{
    use RefreshDatabase;

    private string $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('decision.groq.key', '');
        config()->set('decision.groq.model', 'llama-3.3-70b-versatile');
        config()->set('decision.groq.timeout_ms', 6000);
        config()->set('decision.groq.max_input_chars', 20000);
        config()->set('decision.max_reroll', 2);
        $this->sessionId = Str::uuid()->toString();
    }

    public function test_create_decision_returns_requested_option_count(): void
    {
        $response = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Should I ship on Friday?',
            'option_count' => 4,
            'mode' => 'practical',
        ]);

        $response->assertStatus(201);
        $response->assertJsonCount(4, 'options');
        $this->assertSame(4, $response->json('decision.option_count'));
        $this->assertNotEmpty($response->json('decision.id'));
    }

    public function test_pick_sets_chosen_option_and_status(): void
    {
        $create = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Should I change jobs?',
            'option_count' => 3,
            'mode' => 'practical',
        ]);

        $create->assertStatus(201);
        $decisionId = $create->json('decision.id');

        $pick = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/pick");
        $pick->assertStatus(200);

        $this->assertSame('PICKED', $pick->json('decision.status'));
        $this->assertNotEmpty($pick->json('decision.chosen_option_id'));
        $this->assertSame(
            $pick->json('decision.chosen_option_id'),
            $pick->json('chosen_option.id')
        );
    }

    public function test_pick_is_deterministic_with_same_seed(): void
    {
        $create = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Should I refactor this module?',
            'option_count' => 3,
            'mode' => 'practical',
        ]);

        $decisionId = $create->json('decision.id');
        $seed = 'fixed-seed';

        $firstPick = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/pick", [
                'seed' => $seed,
            ]);
        $firstPick->assertStatus(200);
        $firstChoice = $firstPick->json('decision.chosen_option_id');

        $secondPick = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/pick", [
                'seed' => $seed,
            ]);
        $secondPick->assertStatus(200);
        $secondChoice = $secondPick->json('decision.chosen_option_id');

        $this->assertSame($firstChoice, $secondChoice);
    }

    public function test_reroll_limit_is_enforced(): void
    {
        config()->set('decision.max_reroll', 1);

        $create = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Should I buy new hardware?',
            'option_count' => 3,
            'mode' => 'practical',
        ]);

        $decisionId = $create->json('decision.id');

        $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/pick")
            ->assertStatus(200);

        $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/reroll")
            ->assertStatus(200);

        $blocked = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson("/api/decisions/{$decisionId}/reroll");
        $this->assertSame(409, $blocked->status());
        $this->assertSame('REROLL_LIMIT', $blocked->json('error.code'));
    }

    public function test_fallback_generator_used_when_groq_key_missing(): void
    {
        $response = $this->withUnencryptedCookie('rda_sid', $this->sessionId)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Should I learn Rust?',
            'option_count' => 3,
            'mode' => 'practical',
        ]);

        $response->assertStatus(201);
        $response->assertJsonCount(3, 'options');

        $options = $response->json('options');
        foreach ($options as $option) {
            $combined = strtolower(
                ($option['label'] ?? '') . ' ' . ($option['rationale'] ?? '') . ' ' . ($option['next_step'] ?? '')
            );
            $this->assertStringContainsString('rust', $combined);
        }
    }
}
