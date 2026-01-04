<?php

namespace App\Core;

use App\Handler\TaskHandlerInterface;
use App\Handler\TranslationHandler;

class Executor
{
    private array $handlers = [];

    public function __construct()
    {
        $this->registerHandler('translate', new TranslationHandler());
    }

    public function registerHandler(string $type, TaskHandlerInterface $handler): void
    {
        $this->handlers[$type] = $handler;
    }

    public function execute(Task $task): mixed
    {
        $type = $task->type;
        
        if (!isset($this->handlers[$type])) {
            throw new \Exception("No handler registered for task type: {$type}");
        }

        return $this->handlers[$type]->handle($task);
    }
}
