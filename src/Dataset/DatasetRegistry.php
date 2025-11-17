<?php

declare(strict_types=1);

namespace BlackCat\Vision\Dataset;

use InvalidArgumentException;

final class DatasetRegistry
{
    /** @var array<string,DatasetProfile> */
    private array $datasets = [];

    /**
     * @param array<int,array<string,mixed>> $definitions
     */
    public function __construct(array $definitions)
    {
        foreach ($definitions as $definition) {
            if (!is_array($definition)) {
                continue;
            }
            $profile = DatasetProfile::fromArray($definition);
            $this->datasets[$profile->id()] = $profile;
        }
    }

    /**
     * @return DatasetProfile[]
     */
    public function all(): array
    {
        return array_values($this->datasets);
    }

    public function get(string $id): DatasetProfile
    {
        if (!isset($this->datasets[$id])) {
            throw new InvalidArgumentException("Unknown dataset {$id}");
        }

        return $this->datasets[$id];
    }

    /**
     * @return DatasetProfile[]
     */
    public function forTask(string $task): array
    {
        return array_values(array_filter(
            $this->datasets,
            static fn (DatasetProfile $dataset): bool => $dataset->supportsTask($task)
        ));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function toArray(): array
    {
        return array_map(static fn (DatasetProfile $profile): array => $profile->toArray(), $this->datasets);
    }
}
