<?php

namespace Tests\Unit;

use App\Core\Task;
use App\Core\TaskLedger;
use PHPUnit\Framework\TestCase;

class TaskLedgerTest extends TestCase
{
    private string $testFile;
    private TaskLedger $ledger;

    protected function setUp(): void
    {
        $this->testFile = sys_get_temp_dir() . '/test-ledger-' . uniqid() . '.json';
        $this->ledger = new TaskLedger($this->testFile);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->testFile)) {
            unlink($this->testFile);
        }
    }

    public function testLedgerCreatesFile(): void
    {
        $this->assertFileExists($this->testFile);
    }

    public function testSaveAndLoadTask(): void
    {
        $task = new Task(
            id: 'test-save-1',
            type: 'translate',
            payload: ['file' => 'test.txt']
        );

        $this->ledger->save($task);
        $tasks = $this->ledger->loadAll();

        $this->assertCount(1, $tasks);
        $this->assertEquals('test-save-1', $tasks[0]->id);
    }

    public function testUpdateExistingTask(): void
    {
        $task = new Task(id: 'test-update-1', type: 'translate');
        $this->ledger->save($task);

        $task->status = Task::STATUS_COMPLETED;
        $task->result = ['success' => true];
        $this->ledger->save($task);

        $loaded = $this->ledger->getById('test-update-1');
        $this->assertEquals(Task::STATUS_COMPLETED, $loaded->status);
        $this->assertEquals(['success' => true], $loaded->result);
    }

    public function testGetPendingTask(): void
    {
        $task1 = new Task(id: 'completed-1', type: 'translate', status: Task::STATUS_COMPLETED);
        $task2 = new Task(id: 'pending-1', type: 'translate', status: Task::STATUS_PENDING);
        $task3 = new Task(id: 'failed-1', type: 'translate', status: Task::STATUS_FAILED);

        $this->ledger->save($task1);
        $this->ledger->save($task2);
        $this->ledger->save($task3);

        $pending = $this->ledger->getPending();
        $this->assertNotNull($pending);
        $this->assertEquals('pending-1', $pending->id);
    }

    public function testGetByIdReturnsNull(): void
    {
        $task = $this->ledger->getById('non-existent');
        $this->assertNull($task);
    }

    public function testMultipleTasks(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $task = new Task(id: "task-{$i}", type: 'test');
            $this->ledger->save($task);
        }

        $tasks = $this->ledger->loadAll();
        $this->assertCount(5, $tasks);
    }
}
