<?php

namespace Tests\E2E;

use App\Core\Task;
use App\Core\TaskLedger;
use App\Core\Executor;
use App\Core\Orchestrator;
use App\Agent\DiagnosticAgent;
use PHPUnit\Framework\TestCase;

class TranslationWorkflowTest extends TestCase
{
    private string $testFile;
    private string $testDataDir;
    private TaskLedger $ledger;

    protected function setUp(): void
    {
        $this->testFile = sys_get_temp_dir() . '/test-e2e-' . uniqid() . '.json';
        $this->testDataDir = sys_get_temp_dir() . '/test-data-' . uniqid();
        mkdir($this->testDataDir);
        
        $this->ledger = new TaskLedger($this->testFile);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testFile)) {
            unlink($this->testFile);
        }
        
        if (is_dir($this->testDataDir)) {
            array_map('unlink', glob("{$this->testDataDir}/*"));
            rmdir($this->testDataDir);
        }
    }

    public function testCompleteTranslationWorkflow(): void
    {
        // Skip if no API key configured
        if (empty(getenv('OPENAI_API_KEY')) || getenv('OPENAI_API_KEY') === 'test-key') {
            $this->markTestSkipped('No real API key configured for E2E test');
        }

        // Create test file
        $testFile = $this->testDataDir . '/test.txt';
        file_put_contents($testFile, "Hello World\nThis is a test.");

        // Create translation task
        $task = new Task(
            id: bin2hex(random_bytes(8)),
            type: 'translate',
            payload: [
                'source_path' => $testFile,
                'target_lang' => 'Chinese'
            ]
        );

        $this->ledger->save($task);

        // Execute with orchestrator
        $executor = new Executor();
        $diagnosticAgent = new DiagnosticAgent($this->ledger);
        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        ob_start();
        $orchestrator->run(1);
        $output = ob_get_clean();

        // Verify results
        $completedTask = $this->ledger->getById($task->id);
        
        $this->assertEquals(Task::STATUS_COMPLETED, $completedTask->status);
        $this->assertNotNull($completedTask->result);
        $this->assertArrayHasKey('output_path', $completedTask->result);
        
        $outputFile = $completedTask->result['output_path'];
        $this->assertFileExists($outputFile);
        
        $translatedContent = file_get_contents($outputFile);
        $this->assertNotEmpty($translatedContent);
        
        // Cleanup
        if (file_exists($outputFile)) {
            unlink($outputFile);
        }
    }

    public function testWorkflowWithMockHandler(): void
    {
        // This test uses a mock handler to avoid API calls
        $testFile = $this->testDataDir . '/mock-test.txt';
        file_put_contents($testFile, "Test content");

        $task = new Task(
            id: 'mock-workflow-1',
            type: 'mock-translate',
            payload: ['source_path' => $testFile]
        );

        $this->ledger->save($task);

        $executor = new Executor();
        $executor->registerHandler('mock-translate', new class implements \App\Handler\TaskHandlerInterface {
            public function handle(\App\Core\Task $task): mixed {
                $sourcePath = $task->payload['source_path'];
                $outputPath = $sourcePath . '.translated';
                file_put_contents($outputPath, "Mocked translation result");
                
                return [
                    'output_path' => $outputPath,
                    'original_length' => filesize($sourcePath),
                    'translated_length' => strlen("Mocked translation result")
                ];
            }
        });

        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        ob_start();
        $orchestrator->run(1);
        ob_get_clean();

        $completedTask = $this->ledger->getById('mock-workflow-1');
        
        $this->assertEquals(Task::STATUS_COMPLETED, $completedTask->status);
        $this->assertFileExists($completedTask->result['output_path']);
        
        // Cleanup
        unlink($completedTask->result['output_path']);
    }

    public function testFailureAndDiagnosticWorkflow(): void
    {
        $task = new Task(
            id: 'fail-workflow-1',
            type: 'mock-fail',
            payload: ['test' => 'data']
        );

        $this->ledger->save($task);

        $executor = new Executor();
        $executor->registerHandler('mock-fail', new class implements \App\Handler\TaskHandlerInterface {
            public function handle(\App\Core\Task $task): mixed {
                throw new \Exception('Intentional test failure');
            }
        });

        $diagnosticAgent = $this->createMock(DiagnosticAgent::class);
        $diagnosticAgent->method('diagnose')->willReturn([
            'diagnosis' => 'Test failure detected',
            'action' => 'retry',
            'suggestions' => [
                'retry_with_modifications' => ['retry_count' => 1]
            ]
        ]);

        $orchestrator = new Orchestrator($this->ledger, $executor, $diagnosticAgent);

        ob_start();
        $orchestrator->run(1);
        ob_get_clean();

        $failedTask = $this->ledger->getById('fail-workflow-1');
        
        $this->assertEquals(Task::STATUS_FAILED, $failedTask->status);
        $this->assertNotNull($failedTask->error);
        $this->assertArrayHasKey('diagnostic_report', $failedTask->error);
        
        // Check if retry task was created
        $tasks = $this->ledger->loadAll();
        $retryTasks = array_filter($tasks, fn($t) => $t->parentId === 'fail-workflow-1');
        
        $this->assertNotEmpty($retryTasks);
    }
}
