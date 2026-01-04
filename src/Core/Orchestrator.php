<?php

namespace App\Core;

use App\Agent\DiagnosticAgent;

class Orchestrator
{
    private TaskLedger $ledger;
    private Executor $executor;
    private DiagnosticAgent $diagnosticAgent;
    private bool $running = false;

    public function __construct(TaskLedger $ledger, Executor $executor, DiagnosticAgent $diagnosticAgent)
    {
        $this->ledger = $ledger;
        $this->executor = $executor;
        $this->diagnosticAgent = $diagnosticAgent;
    }

    public function run(int $maxTasks = 0): void
    {
        $this->running = true;
        $processedCount = 0;

        echo "[Orchestrator] Starting task execution loop...\n";

        while ($this->running) {
            $task = $this->ledger->getPending();

            if (!$task) {
                echo "[Orchestrator] No pending tasks found. Exiting.\n";
                break;
            }

            if ($maxTasks > 0 && $processedCount >= $maxTasks) {
                echo "[Orchestrator] Max tasks limit reached. Exiting.\n";
                break;
            }

            $this->processTask($task);
            $processedCount++;
        }

        echo "[Orchestrator] Processed {$processedCount} task(s).\n";
    }

    private function processTask(Task $task): void
    {
        echo "\n[Orchestrator] Processing task: {$task->id} (type: {$task->type})\n";

        $task->status = Task::STATUS_RUNNING;
        $task->updatedAt = date('c');
        $this->ledger->save($task);

        try {
            $result = $this->executor->execute($task);

            $task->status = Task::STATUS_COMPLETED;
            $task->result = $result;
            $task->updatedAt = date('c');
            $this->ledger->save($task);

            echo "[Orchestrator] Task {$task->id} completed successfully.\n";
            if (is_array($result)) {
                echo "  Result: " . json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";
            }

        } catch (\Exception $e) {
            echo "[Orchestrator] Task {$task->id} failed: {$e->getMessage()}\n";

            $task->status = Task::STATUS_FAILED;
            $task->error = [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'timestamp' => date('c')
            ];
            $task->retryCount++;
            $task->updatedAt = date('c');
            $this->ledger->save($task);

            $this->handleFailure($task);
        }
    }

    private function handleFailure(Task $failedTask): void
    {
        echo "[Orchestrator] Initiating diagnostic for task {$failedTask->id}...\n";

        try {
            $diagnosis = $this->diagnosticAgent->diagnose($failedTask);

            echo "[Orchestrator] Diagnosis: {$diagnosis['diagnosis']}\n";
            echo "[Orchestrator] Recommended action: {$diagnosis['action']}\n";

            $failedTask->error['diagnostic_report'] = $diagnosis;
            $this->ledger->save($failedTask);

            if ($diagnosis['action'] === 'retry' && $failedTask->retryCount < 3) {
                echo "[Orchestrator] Creating retry task...\n";
                $this->createRetryTask($failedTask, $diagnosis['suggestions']['retry_with_modifications'] ?? []);
            } elseif ($diagnosis['action'] === 'split' && !empty($diagnosis['suggestions']['split_into'])) {
                echo "[Orchestrator] Splitting task into subtasks...\n";
                $this->splitTask($failedTask, $diagnosis['suggestions']['split_into']);
            } else {
                echo "[Orchestrator] Task requires manual review.\n";
                $failedTask->status = Task::STATUS_DIAGNOSTIC_REQUIRED;
                $this->ledger->save($failedTask);
            }

        } catch (\Exception $e) {
            echo "[Orchestrator] Diagnostic failed: {$e->getMessage()}\n";
            $failedTask->status = Task::STATUS_DIAGNOSTIC_REQUIRED;
            $this->ledger->save($failedTask);
        }
    }

    private function createRetryTask(Task $originalTask, array $modifications): void
    {
        $payload = array_merge($originalTask->payload, $modifications);

        $retryTask = new Task(
            id: bin2hex(random_bytes(16)),
            type: $originalTask->type,
            status: Task::STATUS_PENDING,
            priority: $originalTask->priority + 1,
            payload: $payload,
            parentId: $originalTask->id,
            retryCount: 0
        );

        $this->ledger->save($retryTask);
        echo "[Orchestrator] Retry task created: {$retryTask->id}\n";
    }

    private function splitTask(Task $originalTask, array $subtasks): void
    {
        foreach ($subtasks as $subtaskData) {
            $subtask = new Task(
                id: bin2hex(random_bytes(16)),
                type: $subtaskData['type'] ?? $originalTask->type,
                status: Task::STATUS_PENDING,
                priority: $originalTask->priority,
                payload: $subtaskData['payload'] ?? [],
                parentId: $originalTask->id
            );

            $this->ledger->save($subtask);
            echo "[Orchestrator] Subtask created: {$subtask->id}\n";
        }
    }

    public function stop(): void
    {
        $this->running = false;
    }
}
