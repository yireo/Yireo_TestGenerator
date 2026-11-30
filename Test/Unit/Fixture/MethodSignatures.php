<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Fixture;

use Magento\Framework\App\Config\ScopeConfigInterface;
use RuntimeException;

class MethodSignatures
{
    public function getString(): string
    {
        return '';
    }

    public function getNullableString(): ?string
    {
        return null;
    }

    public function getSelf(): self
    {
        return $this;
    }

    public function getStatic(): static
    {
        return $this;
    }

    public function getFinal(): FinalDependency
    {
        return new FinalDependency();
    }

    public function getUnion(): string|int
    {
        return 0;
    }

    public function getNullableUnion(): FinalDependency|array|null
    {
        return null;
    }

    public function getVoid(): void
    {
    }

    public function getMixed(): mixed
    {
        return null;
    }

    public function getUntyped()
    {
        return null;
    }

    public function getFalse(): false
    {
        return false;
    }

    public function fail(): never
    {
        throw new RuntimeException('fail');
    }

    public function withArguments(
        string $name,
        ScopeConfigInterface $config,
        ?int $count,
        array &$items,
        $actual,
        int $optional = 1
    ): bool {
        return true;
    }
}
