<?php

namespace App\Agent;

use App\Core\Task;
use App\Core\TaskLedger;
use App\Support\Env;
use PhpAgent\Agent;

class DiagnosticAgent
{
    private Agent $agent;
    private TaskLedger $ledger;

    public function __construct(TaskLedger $ledger)
    {
        $this->ledger = $ledger;
        
        $llmConfig = [
            'provider' => Env::get('PROVIDER', 'openai'),
            'api_key' => Env::get('OPENAI_API_KEY'),
            'model' => Env::get('OPENAI_MODEL', 'gpt-4o'),
        ];

        if ($baseUrl = Env::get('OPENAI_BASE_URL')) {
            $llmConfig['base_url'] = $baseUrl;
        }

        $this->agent = Agent::create([
            'llm' => $llmConfig,
            'max_iterations' => (int) Env::get('MAX_ITERATIONS', 10)
        ]);
    }

    public function diagnose(Task $failedTask): array
    {
        $errorContext = json_encode([
            'task_id' => $failedTask->id,
            'task_type' => $failedTask->type,
            'payload' => $failedTask->payload,
            'error' => $failedTask->error,
            'retry_count' => $failedTask->retryCount
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $prompt = <<<PROMPT
You are a diagnostic agent analyzing a failed task. Based on the error context below, determine:

1. Is this a transient error (network timeout, temporary unavailability)?
2. Is this a logic error (wrong parameters, missing file)?
3. Should we retry? If yes, with what modifications?
4. Should we split the task into smaller subtasks?

Error Context:
{$errorContext}

Respond in JSON format:
{
    "diagnosis": "brief description",
    "action": "retry|split|manual_review",
    "suggestions": {
        "retry_with_modifications": {...},
        "split_into": [...]
    }
}
PROMPT;

        $response = $this->agent->chat($prompt);
        
        try {
            $result = json_decode($response->content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'diagnosis' => 'Failed to parse diagnostic response',
                    'action' => 'manual_review',
                    'suggestions' => []
                ];
            }
            return $result;
        } catch (\Exception $e) {
            return [
                'diagnosis' => 'Diagnostic agent error: ' . $e->getMessage(),
                'action' => 'manual_review',
                'suggestions' => []
            ];
        }
    }
}
