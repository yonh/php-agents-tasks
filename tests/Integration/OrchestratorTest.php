<?php

namespace Tests\Integration;

use App\Core\Task;
use App\Core\TaskLedger;
use App\Core\Executor;
use App\Core\Orchestrator;
use App\Agent\DiagnosticAgent;
use App\Handler\TaskHandlerInterface;
use PHPUnit\Framework\TestCase;

class OrchestratorTest extends TestCase
{
    private string $testFile;
    private TaskLedger $ledger;

    protected function setUp(): void
    {
        $this->testFile = sys_get_temp_dir() . '/test-orchestrator-' . uniqid() . '.json';
        $this->ledger = new TaskLedger($this->testFile);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testFile)) {
            unlink($this->testFile);
        }
    }

    public function testOrchestratorProcessesSuccessfulTask(): void
    {
        $executor = new Executor();
        
        // Register a mock handler that succeeds
        $executor->registerHandler('mock-success', new class implements TaskHandlerInterface {
            public function handle(Task $task): mixed {
                return ['status' => 'success', 'data' => 'processed'];
            }
        });

        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        // Create a pending task
        $task = new Task(id: 'test-1', type: 'mock-success');
        $this->ledger->save($task);

        // Run orchestrator
        ob_start();
        $orchestrator->run(1);
        $output = ob_get_clean();

        // Verify task was completed
        $completedTask = $this->ledger->getById('test-1');
        $this->assertEquals(Task::STATUS_COMPLETED, $completedTask->status);
        $this->assertEquals(['status' => 'success', 'data' => 'processed'], $completedTask->result);
        $this->assertStringContainsString('completed successfully', $output);
    }

    public function testOrchestratorHandlesFailedTask(): void
    {
        $executor = new Executor();
        
        // Register a mock handler that fails
        $executor->registerHandler('mock-fail', new class implements TaskHandlerInterface {
            public function handle(Task $task): mixed {
                throw new \Exception('Simulated failure');
            }
        });

        // Mock diagnostic agent to avoid real LLM calls
        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $diagnosticAgent->method('diagnose')->willReturn([
            'diagnosis' => 'Test failure',
            'action' => 'manual_review',
            'suggestions' => []
        ]);

        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        $task = new Task(id: 'test-fail-1', type: 'mock-fail');
        $this->ledger->save($task);

        ob_start();
        $orchestrator->run(1);
        ob_get_clean();

        $failedTask = $this->ledger->getById('test-fail-1');
        $this->assertEquals(Task::STATUS_DIAGNOSTIC_REQUIRED, $failedTask->status);
        $this->assertNotNull($failedTask->error);
        $this->assertStringContainsString('Simulated failure', $failedTask->error['message']);
    }

    public function testOrchestratorStopsWhenNoTasks(): void
    {
        $executor = new Executor();
        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        ob_start();
        $orchestrator->run();
        $output = ob_get_clean();

        $this->assertStringContainsString('No pending tasks found', $output);
    }

    public function testOrchestratorRespectsMaxTasksLimit(): void
    {
        $executor = new Executor();
        $executor->registerHandler('mock', new class implements TaskHandlerInterface {
            public function handle(Task $task): mixed {
                return ['done' => true];
            }
        });

        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        // Create 5 tasks
        for ($i = 1; $i <= 5; $i++) {
            $task = new Task(id: "task-{$i}", type: 'mock');
            $this->ledger->save($task);
        }

        ob_start();
        $orchestrator->run(3); // Only process 3
        ob_get_clean();

        $tasks = $this->ledger->loadAll();
        $completed = array_filter($tasks, fn($t) => $t->status === Task::STATUS_COMPLETED);
        $pending = array_filter($tasks, fn($t) => $t->status === Task::STATUS_PENDING);

        $this->assertCount(3, $completed);
        $this->assertCount(2, $pending);
    }
}
