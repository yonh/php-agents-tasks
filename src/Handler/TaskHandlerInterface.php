<?php

namespace App\Handler;

use App\Core\Task;

interface TaskHandlerInterface
{
    public function handle(Task $task): mixed;
}
