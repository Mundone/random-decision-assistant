<?php

namespace App\Services;

use App\Models\Decision;
use Illuminate\Support\Str;
use RuntimeException;

class DecisionPicker
{
    /**
     * Deterministically pick an option and persist the decision.
     *
     * @return array{id:string,label:string,rationale:string,next_step:string}
     */
    public function pick(Decision $decision, ?string $seed): array
    {
        $options = $decision->options_json;
        if (!is_array($options) || count($options) === 0) {
            throw new RuntimeException('Decision has no options.');
        }

        $seed = $seed !== null && $seed !== '' ? $seed : Str::uuid()->toString();
        $index = $this->deterministicIndex($seed, (string) $decision->id, count($options));

        $option = $options[$index] ?? null;
        if (!is_array($option) || !isset($option['id'])) {
            throw new RuntimeException('Invalid option payload.');
        }

        $decision->chosen_option_id = (string) $option['id'];
        $decision->rng_seed = $seed;
        $decision->status = 'PICKED';
        $decision->save();

        return $option;
    }

    /**
     * Reroll the decision and persist changes.
     *
     * @return array{id:string,label:string,rationale:string,next_step:string}
     */
    public function reroll(Decision $decision): array
    {
        $maxReroll = (int) config('decision.max_reroll', 2);
        if ($decision->reroll_count >= $maxReroll) {
            throw new RuntimeException('Reroll limit reached.');
        }

        $options = $decision->options_json;
        if (!is_array($options) || count($options) === 0) {
            throw new RuntimeException('Decision has no options.');
        }

        $seed = Str::uuid()->toString();
        $index = $this->deterministicIndex($seed, (string) $decision->id, count($options));

        $currentId = $decision->chosen_option_id;
        if ($currentId !== null && count($options) > 1) {
            $attempts = 0;
            while ($attempts < count($options)) {
                $option = $options[$index] ?? null;
                if (is_array($option) && isset($option['id']) && (string) $option['id'] !== (string) $currentId) {
                    break;
                }
                $index = ($index + 1) % count($options);
                $attempts++;
            }
        }

        $option = $options[$index] ?? null;
        if (!is_array($option) || !isset($option['id'])) {
            throw new RuntimeException('Invalid option payload.');
        }

        $decision->reroll_count = $decision->reroll_count + 1;
        $decision->chosen_option_id = (string) $option['id'];
        $decision->rng_seed = $seed;
        $decision->status = 'PICKED';
        $decision->save();

        return $option;
    }

    private function deterministicIndex(string $seed, string $decisionId, int $count): int
    {
        if ($count <= 0) {
            return 0;
        }

        $hash = hash('sha256', $seed . $decisionId);
        $number = hexdec(substr($hash, 0, 8));

        return $number % $count;
    }
}
