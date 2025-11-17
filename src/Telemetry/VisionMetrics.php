<?php

declare(strict_types=1);

namespace BlackCat\Vision\Telemetry;

final class VisionMetrics
{
    /** @var array<string,float> */
    private array $counters = [];

    public function __construct(private readonly ?string $prometheusFile)
    {
    }

    /**
     * @param array<string,string> $labels
     */
    public function increment(string $metric, array $labels = [], float $value = 1.0): void
    {
        $key = $this->key($metric, $labels);
        $this->counters[$key] = ($this->counters[$key] ?? 0) + $value;
        $this->flush();
    }

    /**
     * @return array<int,array{metric:string,labels:array<string,string>,value:float}>
     */
    public function export(): array
    {
        $rows = [];
        foreach ($this->counters as $key => $value) {
            [$metric, $labels] = $this->decodeKey($key);
            $rows[] = [
                'metric' => $metric,
                'labels' => $labels,
                'value' => $value,
            ];
        }

        return $rows;
    }

    private function flush(): void
    {
        if ($this->prometheusFile === null) {
            return;
        }

        $dir = dirname($this->prometheusFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $lines = [];
        foreach ($this->counters as $key => $value) {
            [$metric, $labels] = $this->decodeKey($key);
            $lines[] = sprintf('%s%s %s', $metric, $this->formatLabels($labels), (string)$value);
        }

        file_put_contents($this->prometheusFile, implode(PHP_EOL, $lines));
    }

    /**
     * @param array<string,string> $labels
     */
    private function key(string $metric, array $labels): string
    {
        ksort($labels);
        return $metric . '|' . json_encode($labels, JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return array{0:string,1:array<string,string>}
     */
    private function decodeKey(string $key): array
    {
        [$metric, $labels] = array_pad(explode('|', $key, 2), 2, '[]');
        $decoded = json_decode($labels, true);
        return [$metric, is_array($decoded) ? array_map('strval', $decoded) : []];
    }

    /**
     * @param array<string,string> $labels
     */
    private function formatLabels(array $labels): string
    {
        if ($labels === []) {
            return '';
        }

        $pairs = [];
        foreach ($labels as $key => $value) {
            $pairs[] = sprintf('%s="%s"', $key, addslashes($value));
        }

        return '{' . implode(',', $pairs) . '}';
    }
}
