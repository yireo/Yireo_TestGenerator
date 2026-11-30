<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Fixture;

use Countable;
use Iterator;
use Magento\Framework\App\Config\ScopeConfigInterface;

class ConstructorArguments
{
    public function __construct(
        public $untyped,
        public string $string,
        public int $int,
        public float $float,
        public bool $bool,
        public array $array,
        public ?string $nullable,
        public mixed $mixed,
        public string|int $scalarUnion,
        public ScopeConfigInterface|string|null $classUnion,
        public Countable&Iterator $intersection,
        public ScopeConfigInterface $interface,
        public FinalDependency $final,
        public string $optional = 'optional'
    ) {
    }

    public function getString(): string
    {
        return $this->string;
    }
}
