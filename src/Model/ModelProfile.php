<?php

declare(strict_types=1);

namespace BlackCat\Vision\Model;

final class ModelProfile
{
    /** @param list<string> $supports */
    private function __construct(
        private readonly string $id,
        private readonly string $version,
        private readonly string $type,
        private readonly string $entrypoint,
        private readonly string $artifact,
        private readonly ?string $hash,
        private readonly ?string $signedBy,
        private readonly array $supports,
        /** @var array<string,float> */
        private readonly array $thresholds
    ) {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $supports = array_values(array_filter(is_array($payload['supports'] ?? null) ? $payload['supports'] : []));
        $thresholds = [];
        foreach (is_array($payload['thresholds'] ?? null) ? $payload['thresholds'] : [] as $key => $value) {
            $thresholds[(string)$key] = (float)$value;
        }

        return new self(
            id: (string)($payload['id'] ?? uniqid('model-', true)),
            version: (string)($payload['version'] ?? '0.0.0'),
            type: (string)($payload['type'] ?? 'onnx'),
            entrypoint: (string)($payload['entrypoint'] ?? 'vision.pipeline'),
            artifact: (string)($payload['artifact'] ?? ''),
            hash: isset($payload['hash']) ? (string)$payload['hash'] : null,
            signedBy: isset($payload['signed_by']) ? (string)$payload['signed_by'] : null,
            supports: $supports,
            thresholds: $thresholds,
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function version(): string
    {
        return $this->version;
    }

    public function entrypoint(): string
    {
        return $this->entrypoint;
    }

    public function artifact(): string
    {
        return $this->artifact;
    }

    public function hash(): ?string
    {
        return $this->hash;
    }

    public function signedBy(): ?string
    {
        return $this->signedBy;
    }

    /**
     * @return list<string>
     */
    public function supports(): array
    {
        return $this->supports;
    }

    /**
     * @return array<string,float>
     */
    public function thresholds(): array
    {
        return $this->thresholds;
    }

    public function supportsDataset(string $datasetId): bool
    {
        return $this->supports === [] || in_array($datasetId, $this->supports, true);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'type' => $this->type,
            'entrypoint' => $this->entrypoint,
            'artifact' => $this->artifact,
            'hash' => $this->hash,
            'signed_by' => $this->signedBy,
            'supports' => $this->supports,
            'thresholds' => $this->thresholds,
        ];
    }
}
