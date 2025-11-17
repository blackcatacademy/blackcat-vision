<?php

declare(strict_types=1);

namespace BlackCat\Vision\Integration;

use BlackCat\Database\Outbox\OutboxRecord;
use Throwable;

final class DatabaseBridge
{
    public function __construct(private readonly ?string $outboxFile)
    {
        if ($this->outboxFile !== null) {
            $dir = dirname($this->outboxFile);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    public static function boot(?string $outboxFile): self
    {
        return new self($outboxFile);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    public function record(array $payload): ?array
    {
        if ($this->outboxFile === null) {
            return null;
        }

        $record = null;
        if (class_exists(OutboxRecord::class)) {
            try {
                $record = OutboxRecord::fromPayloadArray(
                    eventType: 'vision.pipeline.prediction',
                    payload: $payload,
                    aggregateId: $payload['dataset_id'] ?? null,
                    streamName: 'vision_predictions',
                    routingKey: $payload['model_id'] ?? null,
                );
            } catch (Throwable) {
                $record = null;
            }
        }

        $line = [
            'event_type' => $record?->eventType ?? 'vision.pipeline.prediction',
            'payload' => $payload,
            'aggregate_id' => $record?->aggregateId ?? ($payload['dataset_id'] ?? null),
            'recorded_at' => date(DATE_ATOM),
            'trace_id' => $record?->traceId,
        ];

        file_put_contents($this->outboxFile, json_encode($line, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
        return $line;
    }

    /**
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        return [
            'outbox_file' => $this->outboxFile,
            'available' => $this->outboxFile !== null,
        ];
    }
}
