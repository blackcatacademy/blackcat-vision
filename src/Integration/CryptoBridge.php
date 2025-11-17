<?php

declare(strict_types=1);

namespace BlackCat\Vision\Integration;

use BlackCat\Crypto\Config\CryptoConfig;
use BlackCat\Crypto\CryptoManager;
use Throwable;

final class CryptoBridge
{
    private function __construct(
        private readonly ?CryptoManager $manager,
        private readonly string $context
    ) {
    }

    public static function boot(string $context): self
    {
        if (!class_exists(CryptoManager::class)) {
            return new self(null, $context);
        }

        try {
            $manager = CryptoManager::boot(CryptoConfig::fromEnv());
            return new self($manager, $context);
        } catch (Throwable) {
            return new self(null, $context);
        }
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>|null
     */
    public function seal(array $payload): ?array
    {
        if ($this->manager === null) {
            return null;
        }

        try {
            $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
            $envelope = $this->manager->encryptContext($this->context, $json ?: '{}');
            return [
                'context' => $envelope->context,
                'encoded' => $envelope->encode(),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function describe(): array
    {
        return [
            'context' => $this->context,
            'available' => $this->manager !== null,
        ];
    }
}
