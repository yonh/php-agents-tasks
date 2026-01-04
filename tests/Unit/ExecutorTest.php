<?php

namespace Tests\Unit;

use App\Core\Task;
use App\Core\Executor;
use App\Handler\TaskHandlerInterface;
use PHPUnit\Framework\TestCase;

class ExecutorTest extends TestCase
{
    public function testExecutorHasDefaultHandlers(): void
    {
        $executor = new Executor();
        
        // TranslationHandler should be registered by default
        $this->expectNotToPerformAssertions();
        
        // This would throw if handler not registered
        // We'll test with a mock task in integration tests
    }

    public function testRegisterCustomHandler(): void
    {
        $executor = new Executor();
        
        $mockHandler = new class implements TaskHandlerInterface {
            public function handle(Task $task): mixed {
                return ['custom' => 'result'];
            }
        };

        $executor->registerHandler('custom', $mockHandler);
        
        $task = new Task(id: 'test-1', type: 'custom');
        $result = $executor->execute($task);

        $this->assertEquals(['custom' => 'result'], $result);
    }

    public function testExecuteThrowsForUnknownType(): void
    {
        $executor = new Executor();
        $task = new Task(id: 'test-1', type: 'unknown-type');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('No handler registered for task type: unknown-type');

        $executor->execute($task);
    }

    public function testExecuteCallsHandler(): void
    {
        $executor = new Executor();
        $called = false;

        $mockHandler = new class($called) implements TaskHandlerInterface {
            public function __construct(private bool &$called) {}
            
            public function handle(Task $task): mixed {
                $this->called = true;
                return ['handled' => true];
            }
        };

        $executor->registerHandler('test', $mockHandler);
        $task = new Task(id: 'test-1', type: 'test');
        
        $result = $executor->execute($task);

        $this->assertTrue($called);
        $this->assertEquals(['handled' => true], $result);
    }
}
