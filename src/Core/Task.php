<?php

namespace App\Core;

class Task
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_DIAGNOSTIC_REQUIRED = 'diagnostic_required';

    public function __construct(
        public string $id,
        public string $type,
        public string $status = self::STATUS_PENDING,
        public int $priority = 1,
        public array $payload = [],
        public ?string $parentId = null,
        public int $retryCount = 0,
        public mixed $result = null,
        public ?array $error = null,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
        if (empty($this->createdAt)) {
            $this->createdAt = date('c');
        }
        $this->updatedAt = date('c');
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            type: $data['type'],
            status: $data['status'] ?? self::STATUS_PENDING,
            priority: $data['priority'] ?? 1,
            payload: $data['payload'] ?? [],
            parentId: $data['parent_id'] ?? null,
            retryCount: $data['retry_count'] ?? 0,
            result: $data['result'] ?? null,
            error: $data['error'] ?? null,
            createdAt: $data['created_at'] ?? '',
            updatedAt: $data['updated_at'] ?? ''
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'priority' => $this->priority,
            'payload' => $this->payload,
            'parent_id' => $this->parentId,
            'retry_count' => $this->retryCount,
            'result' => $this->result,
            'error' => $this->error,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
