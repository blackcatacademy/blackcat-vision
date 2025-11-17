<?php

declare(strict_types=1);

namespace BlackCat\Vision\Security;

use BlackCat\Vision\Config\VisionConfig;
use BlackCat\Vision\Dataset\DatasetRegistry;
use BlackCat\Vision\Model\ModelRegistry;

final class SecurityScanner
{
    public function __construct(
        private readonly VisionConfig $config,
        private readonly DatasetRegistry $datasets,
        private readonly ModelRegistry $models,
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function run(): array
    {
        $policy = $this->config->securityPolicy();
        $issues = [];

        $allowedModels = array_map('strval', $policy['allowed_models'] ?? []);
        foreach ($this->models->all() as $model) {
            if ($allowedModels && !in_array($model->id(), $allowedModels, true)) {
                $issues[] = sprintf('Model %s is not whitelisted.', $model->id());
            }
            if ($policy['require_signed_artifacts'] ?? false) {
                if ($model->hash() === null || $model->signedBy() === null) {
                    $issues[] = sprintf('Model %s is missing hash or signer.', $model->id());
                }
            }
        }

        $expectedTasks = array_map('strval', $policy['expected_tasks'] ?? []);
        foreach ($this->datasets->all() as $dataset) {
            $encryption = $dataset->encryption();
            if (!$encryption || empty($encryption['context'])) {
                $issues[] = sprintf('Dataset %s has no encryption context.', $dataset->id());
            }

            if ($expectedTasks !== []) {
                foreach ($dataset->tasks() as $task) {
                    if (!in_array($task, $expectedTasks, true)) {
                        $issues[] = sprintf('Dataset %s task %s not in expected policy list.', $dataset->id(), $task);
                    }
                }
            }
        }

        if ($this->config->telemetryFile() === null) {
            $issues[] = 'Telemetry output file not configured.';
        }

        $status = $issues === [] ? 'ok' : 'attention';

        return [
            'status' => $status,
            'issues' => $issues,
            'policy' => $policy,
        ];
    }
}
