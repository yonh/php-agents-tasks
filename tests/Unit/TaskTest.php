<?php

namespace Tests\Unit;

use App\Core\Task;
use PHPUnit\Framework\TestCase;

class TaskTest extends TestCase
{
    public function testTaskCreation(): void
    {
        $task = new Task(
            id: 'test-123',
            type: 'translate',
            payload: ['source' => 'test.txt']
        );

        $this->assertEquals('test-123', $task->id);
        $this->assertEquals('translate', $task->type);
        $this->assertEquals(Task::STATUS_PENDING, $task->status);
        $this->assertEquals(['source' => 'test.txt'], $task->payload);
    }

    public function testTaskToArray(): void
    {
        $task = new Task(
            id: 'test-456',
            type: 'summary',
            priority: 5
        );

        $array = $task->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('test-456', $array['id']);
        $this->assertEquals('summary', $array['type']);
        $this->assertEquals(5, $array['priority']);
    }

    public function testTaskFromArray(): void
    {
        $data = [
            'id' => 'test-789',
            'type' => 'translate',
            'status' => Task::STATUS_COMPLETED,
            'payload' => ['file' => 'data.txt'],
            'result' => ['output' => 'translated.txt']
        ];

        $task = Task::fromArray($data);

        $this->assertEquals('test-789', $task->id);
        $this->assertEquals(Task::STATUS_COMPLETED, $task->status);
        $this->assertEquals(['output' => 'translated.txt'], $task->result);
    }

    public function testTaskStatusConstants(): void
    {
        $this->assertEquals('pending', Task::STATUS_PENDING);
        $this->assertEquals('running', Task::STATUS_RUNNING);
        $this->assertEquals('completed', Task::STATUS_COMPLETED);
        $this->assertEquals('failed', Task::STATUS_FAILED);
        $this->assertEquals('diagnostic_required', Task::STATUS_DIAGNOSTIC_REQUIRED);
    }
}
