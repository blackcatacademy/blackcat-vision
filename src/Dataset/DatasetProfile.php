<?php

declare(strict_types=1);

namespace BlackCat\Vision\Dataset;

final class DatasetProfile
{
    /** @param list<string> $tasks */
    private function __construct(
        private readonly string $id,
        private readonly string $name,
        private readonly string $source,
        private readonly array $tasks,
        private readonly int $retentionDays,
        private readonly ?string $dbTable,
        /** @var array<string,string> */
        private readonly array $metadata,
        /** @var list<string> */
        private readonly array $labels,
        /** @var array<string,mixed>|null */
        private readonly ?array $encryption
    ) {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $tasks = array_values(array_filter(is_array($payload['tasks'] ?? null) ? $payload['tasks'] : []));
        $metadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
        $labels = array_values(array_filter(is_array($payload['labels'] ?? null) ? $payload['labels'] : []));
        $encryption = is_array($payload['encryption'] ?? null) ? $payload['encryption'] : null;

        return new self(
            id: (string)($payload['id'] ?? uniqid('dataset-', true)),
            name: (string)($payload['name'] ?? 'dataset'),
            source: (string)($payload['source'] ?? ''),
            tasks: $tasks,
            retentionDays: (int)($payload['retention_days'] ?? 7),
            dbTable: isset($payload['db_table']) ? (string)$payload['db_table'] : null,
            metadata: $metadata,
            labels: $labels,
            encryption: $encryption,
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function source(): string
    {
        return $this->source;
    }

    /**
     * @return list<string>
     */
    public function tasks(): array
    {
        return $this->tasks;
    }

    public function retentionDays(): int
    {
        return $this->retentionDays;
    }

    public function dbTable(): ?string
    {
        return $this->dbTable;
    }

    /**
     * @return array<string,string>
     */
    public function metadata(): array
    {
        return $this->metadata;
    }

    /**
     * @return list<string>
     */
    public function labels(): array
    {
        return $this->labels;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function encryption(): ?array
    {
        return $this->encryption;
    }

    public function supportsTask(string $task): bool
    {
        return in_array($task, $this->tasks, true);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'source' => $this->source,
            'tasks' => $this->tasks,
            'retention_days' => $this->retentionDays,
            'db_table' => $this->dbTable,
            'metadata' => $this->metadata,
            'labels' => $this->labels,
            'encryption' => $this->encryption,
        ];
    }
}
