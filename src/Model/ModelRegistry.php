<?php

declare(strict_types=1);

namespace BlackCat\Vision\Model;

use InvalidArgumentException;

final class ModelRegistry
{
    /** @var array<string,ModelProfile> */
    private array $models = [];

    /**
     * @param array<int,array<string,mixed>> $definitions
     */
    public function __construct(array $definitions)
    {
        foreach ($definitions as $definition) {
            if (!is_array($definition)) {
                continue;
            }
            $profile = ModelProfile::fromArray($definition);
            $this->models[$profile->id()] = $profile;
        }
    }

    /**
     * @return ModelProfile[]
     */
    public function all(): array
    {
        return array_values($this->models);
    }

    public function get(string $id): ModelProfile
    {
        if (!isset($this->models[$id])) {
            throw new InvalidArgumentException("Unknown model {$id}");
        }

        return $this->models[$id];
    }

    public function findSupporting(string $datasetId): ?ModelProfile
    {
        foreach ($this->models as $model) {
            if ($model->supportsDataset($datasetId)) {
                return $model;
            }
        }

        return null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function toArray(): array
    {
        return array_map(static fn (ModelProfile $model): array => $model->toArray(), $this->models);
    }
}
