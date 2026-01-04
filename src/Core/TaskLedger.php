<?php

namespace App\Core;

class TaskLedger
{
    private string $filePath;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
        
        if (!file_exists(dirname($this->filePath))) {
            mkdir(dirname($this->filePath), 0777, true);
        }
        
        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([]));
        }
    }

    public function loadAll(): array
    {
        $content = file_get_contents($this->filePath);
        $data = json_decode($content, true) ?: [];
        return array_map(fn($item) => Task::fromArray($item), $data);
    }

    public function save(Task $task): void
    {
        $tasks = $this->loadAll();
        $found = false;
        
        foreach ($tasks as $i => $t) {
            if ($t->id === $task->id) {
                $tasks[$i] = $task;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $tasks[] = $task;
        }
        
        $this->persist($tasks);
    }

    private function persist(array $tasks): void
    {
        $data = array_map(fn($task) => $task->toArray(), $tasks);
        file_put_contents(
            $this->filePath,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function getPending(): ?Task
    {
        foreach ($this->loadAll() as $task) {
            if ($task->status === Task::STATUS_PENDING) {
                return $task;
            }
        }
        return null;
    }

    public function getById(string $id): ?Task
    {
        foreach ($this->loadAll() as $task) {
            if ($task->id === $id) {
                return $task;
            }
        }
        return null;
    }
}
