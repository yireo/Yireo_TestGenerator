<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Fixture;

class ChildMethodSignatures extends MethodSignatures
{
    public function getChild(int $number): int
    {
        return $this->getDouble($number);
    }

    protected function getProtected(): int
    {
        return 1;
    }

    private function getDouble(int $number): int
    {
        return $number * 2;
    }
}
