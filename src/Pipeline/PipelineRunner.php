<?php

declare(strict_types=1);

namespace BlackCat\Vision\Pipeline;

use BlackCat\Vision\Dataset\DatasetRegistry;
use BlackCat\Vision\Integration\AuthBridge;
use BlackCat\Vision\Integration\CryptoBridge;
use BlackCat\Vision\Integration\DatabaseBridge;
use BlackCat\Vision\Integration\OrchestratorBridge;
use BlackCat\Vision\Model\ModelProfile;
use BlackCat\Vision\Model\ModelRegistry;
use BlackCat\Vision\Telemetry\VisionMetrics;
use InvalidArgumentException;

final class PipelineRunner
{
    public function __construct(
        private readonly DatasetRegistry $datasets,
        private readonly ModelRegistry $models,
        private readonly VisionMetrics $metrics,
        private readonly DatabaseBridge $database,
        private readonly CryptoBridge $crypto,
        private readonly OrchestratorBridge $orchestrator,
        private readonly AuthBridge $auth,
        private readonly string $predictionsFile,
        private readonly string $reportsDir,
        private readonly string $artifactsDir,
    ) {
        $predictionDir = dirname($this->predictionsFile);
        if (!is_dir($predictionDir)) {
            mkdir($predictionDir, 0775, true);
        }

        foreach ([$this->reportsDir, $this->artifactsDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    public function plan(string $datasetId, ?string $modelId = null): PipelinePlan
    {
        $dataset = $this->datasets->get($datasetId);
        $model = $modelId !== null ? $this->models->get($modelId) : $this->models->findSupporting($datasetId);
        if (!$model instanceof ModelProfile) {
            throw new InvalidArgumentException("No model available for dataset {$datasetId}");
        }

        $steps = [
            ['id' => 'fetch_dataset', 'description' => 'Fetch dataset frames and normalize metadata.'],
            ['id' => 'decrypt', 'description' => 'Decrypt/envelope frames via blackcat-crypto.'],
            ['id' => 'run_inference', 'description' => sprintf('Run %s (%s).', $model->id(), $model->entrypoint())],
            ['id' => 'persist', 'description' => 'Persist detections into blackcat-database / NDJSON store.'],
            ['id' => 'dispatch', 'description' => 'Notify blackcat-orchestrator + messaging bus.'],
        ];

        return new PipelinePlan($dataset, $model, $steps);
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function run(string $datasetId, ?string $modelId = null, array $options = []): array
    {
        $plan = $this->plan($datasetId, $modelId);
        $limit = max(1, (int)($options['limit'] ?? 5));
        $predictions = [];
        $dataset = $plan->dataset();
        $model = $plan->model();
        $labels = $dataset->labels() ?: ['unknown'];

        for ($i = 0; $i < $limit; $i++) {
            $score = mt_rand(600, 999) / 1000;
            $label = $labels[array_rand($labels)];
            $payload = [
                'dataset_id' => $dataset->id(),
                'model_id' => $model->id(),
                'frame' => sprintf('frame-%04d', $i + 1),
                'label' => $label,
                'score' => $score,
                'recorded_at' => date(DATE_ATOM),
            ];

            $sealed = $this->crypto->seal($payload);
            if ($sealed !== null) {
                $payload['sealed'] = $sealed;
            }

            $predictions[] = $payload;
            $this->metrics->increment('vision_predictions_total', ['dataset' => $dataset->id(), 'model' => $model->id()]);
            $this->database->record($payload);
        }

        $this->metrics->increment('vision_pipeline_runs_total', ['dataset' => $dataset->id(), 'model' => $model->id()]);
        $this->appendNdjson($this->predictionsFile, $predictions);
        $reportPath = $this->writeReport($plan, $predictions);
        $jobId = $this->orchestrator->dispatch([
            'dataset' => $dataset->id(),
            'model' => $model->id(),
            'count' => count($predictions),
            'report' => $reportPath,
        ]);

        $token = $this->auth->serviceToken();

        return [
            'dataset' => $dataset->id(),
            'model' => $model->id(),
            'generated' => count($predictions),
            'plan' => $plan->toArray(),
            'job_id' => $jobId,
            'auth_token_issued' => $token !== null,
            'report' => $reportPath,
        ];
    }

    /**
     * @param list<array<string,mixed>> $predictions
     */
    private function appendNdjson(string $path, array $predictions): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $handle = fopen($path, 'ab');
        if ($handle === false) {
            throw new InvalidArgumentException('Cannot open predictions file.');
        }

        foreach ($predictions as $prediction) {
            fwrite($handle, json_encode($prediction, JSON_UNESCAPED_SLASHES) . PHP_EOL);
        }

        fclose($handle);
    }

    /**
     * @param list<array<string,mixed>> $predictions
     */
    private function writeReport(PipelinePlan $plan, array $predictions): string
    {
        if (!is_dir($this->reportsDir)) {
            mkdir($this->reportsDir, 0775, true);
        }

        $path = rtrim($this->reportsDir, DIRECTORY_SEPARATOR) . '/pipeline-report-' . date('Ymd-His') . '.json';
        $summary = [
            'plan' => $plan->toArray(),
            'predictions' => $predictions,
            'generated_at' => date(DATE_ATOM),
        ];

        file_put_contents($path, json_encode($summary, JSON_PRETTY_PRINT));
        return $path;
    }
}
