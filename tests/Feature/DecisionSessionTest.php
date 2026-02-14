<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DecisionSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('decision.groq.key', '');
        config()->set('decision.groq.model', 'llama-3.3-70b-versatile');
        config()->set('decision.groq.timeout_ms', 6000);
        config()->set('decision.groq.max_input_chars', 20000);
        config()->set('decision.max_reroll', 2);
    }

    public function test_decisions_are_isolated_by_session(): void
    {
        $sessionA = Str::uuid()->toString();
        $sessionB = Str::uuid()->toString();

        $createA = $this->withUnencryptedCookie('rda_sid', $sessionA)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'A decision',
            'option_count' => 2,
            'mode' => 'practical',
        ]);
        $createA->assertStatus(201);
        $decisionA = $createA->json('decision.id');

        $createB = $this->withUnencryptedCookie('rda_sid', $sessionB)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'B decision',
            'option_count' => 2,
            'mode' => 'practical',
        ]);
        $createB->assertStatus(201);

        $listA = $this->withUnencryptedCookie('rda_sid', $sessionA)
            ->withCredentials()
            ->getJson('/api/decisions');
        $listA->assertStatus(200);
        $listA->assertJsonCount(1, 'decisions');
        $this->assertSame($decisionA, $listA->json('decisions.0.decision.id'));

        $listB = $this->withUnencryptedCookie('rda_sid', $sessionB)
            ->withCredentials()
            ->getJson('/api/decisions');
        $listB->assertStatus(200);
        $listB->assertJsonCount(1, 'decisions');
        $this->assertNotSame($decisionA, $listB->json('decisions.0.decision.id'));
    }

    public function test_accessing_other_session_decision_returns_404(): void
    {
        $sessionA = Str::uuid()->toString();
        $sessionB = Str::uuid()->toString();

        $create = $this->withUnencryptedCookie('rda_sid', $sessionA)
            ->withCredentials()
            ->postJson('/api/decisions', [
            'prompt_text' => 'Private decision',
            'option_count' => 2,
            'mode' => 'practical',
        ]);

        $decisionId = $create->json('decision.id');

        $show = $this->withUnencryptedCookie('rda_sid', $sessionB)
            ->withCredentials()
            ->getJson("/api/decisions/{$decisionId}");
        $show->assertStatus(404);
    }
}
