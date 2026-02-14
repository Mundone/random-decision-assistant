<?php

namespace App\Http\Controllers;

use App\Models\Decision;
use App\Services\DecisionPicker;
use App\Services\OptionGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class DecisionController extends Controller
{
    public function __construct(
        private readonly OptionGenerator $optionGenerator,
        private readonly DecisionPicker $decisionPicker,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $maxPromptChars = (int) config('decision.groq.max_input_chars', 20000);
        if ($maxPromptChars < 1000) {
            $maxPromptChars = 1000;
        }

        $validator = Validator::make($request->all(), [
            'prompt_text' => 'required|string|max:' . $maxPromptChars,
            'option_count' => 'sometimes|integer|between:2,4',
            'mode' => 'sometimes|string|in:practical,fun,safe',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('VALIDATION_ERROR', 'Invalid input.', $validator->errors()->toArray(), 422);
        }

        $data = $validator->validated();
        $optionCount = (int) ($data['option_count'] ?? 3);
        $mode = (string) ($data['mode'] ?? 'practical');

        try {
            $options = $this->optionGenerator->generateOptions($data['prompt_text'], $optionCount, $mode);
        } catch (RuntimeException $exception) {
            return $this->errorResponse(
                'GROQ_FAILED',
                $exception->getMessage(),
                ['generation' => $this->optionGenerator->lastDiagnostics()],
                502
            );
        }

        $decision = Decision::create([
            'session_id' => $this->sessionId($request),
            'prompt_text' => $data['prompt_text'],
            'mode' => $mode,
            'option_count' => count($options),
            'options_json' => $options,
            'chosen_option_id' => null,
            'rng_seed' => null,
            'reroll_count' => 0,
            'status' => 'GENERATED',
            'feedback' => null,
        ]);

        return response()->json($this->decisionPayload(
            $decision,
            null,
            $this->optionGenerator->lastDiagnostics()
        ), 201);
    }

    public function pick(Request $request, string $id): JsonResponse
    {
        $decision = $this->findDecision($request, $id);
        if ($decision === null) {
            return $this->errorResponse('NOT_FOUND', 'Decision not found.', [], 404);
        }

        try {
            $option = $this->decisionPicker->pick($decision, $request->input('seed'));
        } catch (RuntimeException $exception) {
            return $this->errorResponse('PICK_FAILED', $exception->getMessage(), [], 400);
        }

        $decision->refresh();

        return response()->json($this->decisionPayload($decision, $option));
    }

    public function reroll(Request $request, string $id): JsonResponse
    {
        $decision = $this->findDecision($request, $id);
        if ($decision === null) {
            return $this->errorResponse('NOT_FOUND', 'Decision not found.', [], 404);
        }

        try {
            $option = $this->decisionPicker->reroll($decision);
        } catch (RuntimeException $exception) {
            $status = $exception->getMessage() === 'Reroll limit reached.' ? 409 : 400;
            $code = $status === 409 ? 'REROLL_LIMIT' : 'REROLL_FAILED';

            return $this->errorResponse($code, $exception->getMessage(), [], $status);
        }

        $decision->refresh();

        return response()->json($this->decisionPayload($decision, $option));
    }

    public function feedback(Request $request, string $id): JsonResponse
    {
        $decision = $this->findDecision($request, $id);
        if ($decision === null) {
            return $this->errorResponse('NOT_FOUND', 'Decision not found.', [], 404);
        }

        $validator = Validator::make($request->all(), [
            'feedback' => 'required|string|in:GOOD,NEUTRAL,BAD',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('VALIDATION_ERROR', 'Invalid input.', $validator->errors()->toArray(), 422);
        }

        $decision->feedback = $validator->validated()['feedback'];
        $decision->save();

        return response()->json($this->decisionPayload($decision));
    }

    public function index(Request $request): JsonResponse
    {
        $decisions = Decision::where('session_id', $this->sessionId($request))
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'decisions' => $decisions->map(fn (Decision $decision) => $this->decisionPayload($decision))->all(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $decision = $this->findDecision($request, $id);
        if ($decision === null) {
            return $this->errorResponse('NOT_FOUND', 'Decision not found.', [], 404);
        }

        return response()->json($this->decisionPayload($decision));
    }

    /**
     * @param array{id:string,label:string,rationale:string,next_step:string}|null $chosenOverride
     */
    /**
     * @param array<string, mixed>|null $generationDiagnostics
     */
    private function decisionPayload(
        Decision $decision,
        ?array $chosenOverride = null,
        ?array $generationDiagnostics = null
    ): array
    {
        $options = $this->normalizeOptions($decision->options_json);
        $chosen = $chosenOverride;

        if ($chosen === null && $decision->chosen_option_id !== null) {
            foreach ($options as $option) {
                if (is_array($option) && ($option['id'] ?? null) === $decision->chosen_option_id) {
                    $chosen = $option;
                    break;
                }
            }
        }

        $payload = [
            'decision' => [
                'id' => (string) $decision->id,
                'prompt_text' => $decision->prompt_text,
                'mode' => $decision->mode,
                'option_count' => (int) $decision->option_count,
                'chosen_option_id' => $decision->chosen_option_id,
                'chosen_option_label' => $this->chosenOptionLabel($decision),
                'rng_seed' => $decision->rng_seed,
                'reroll_count' => (int) $decision->reroll_count,
                'status' => $decision->status,
                'feedback' => $decision->feedback,
                'created_at' => $decision->created_at?->toISOString(),
                'updated_at' => $decision->updated_at?->toISOString(),
            ],
            'options' => $options,
            'chosen_option' => $chosen,
        ];

        if ($generationDiagnostics !== null) {
            $payload['generation'] = $generationDiagnostics;
        }

        return $payload;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeOptions(mixed $options): array
    {
        if (is_array($options)) {
            return array_values($options);
        }

        if (is_string($options)) {
            $decoded = json_decode($options, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return [];
    }

    private function sessionId(Request $request): string
    {
        $sessionId = $request->attributes->get('rda_sid');
        if (is_string($sessionId) && $sessionId !== '') {
            return $sessionId;
        }

        return (string) ($request->cookie('rda_sid') ?? '');
    }

    private function findDecision(Request $request, string $id): ?Decision
    {
        return Decision::where('id', $id)
            ->where('session_id', $this->sessionId($request))
            ->first();
    }

    private function chosenOptionLabel(Decision $decision): ?string
    {
        if ($decision->chosen_option_id === null) {
            return null;
        }

        $options = $this->normalizeOptions($decision->options_json);
        foreach ($options as $option) {
            if (is_array($option) && ($option['id'] ?? null) === $decision->chosen_option_id) {
                return is_string($option['label'] ?? null) ? $option['label'] : null;
            }
        }

        return null;
    }

    private function errorResponse(string $code, string $message, array $details = [], int $status = 400): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
        ], $status);
    }
}
