<?php

declare(strict_types=1);

namespace BlackCat\Vision\Pipeline;

use BlackCat\Vision\Dataset\DatasetProfile;
use BlackCat\Vision\Model\ModelProfile;

final class PipelinePlan
{
    /** @param list<array<string,mixed>> $steps */
    public function __construct(
        private readonly DatasetProfile $dataset,
        private readonly ModelProfile $model,
        private readonly array $steps
    ) {
    }

    public function dataset(): DatasetProfile
    {
        return $this->dataset;
    }

    public function model(): ModelProfile
    {
        return $this->model;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function steps(): array
    {
        return $this->steps;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'dataset' => $this->dataset->toArray(),
            'model' => $this->model->toArray(),
            'steps' => $this->steps,
        ];
    }
}
