<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\GenericTestGenerator;

use ReflectionMethod;
use Yireo\TestGenerator\Generator\PhpGenerator;
use Yireo\TestGenerator\Generator\TestCodeGenerator;
use Yireo\TestGenerator\Model\ClassStub;

class TestMethodCallMethod
{
    public function __construct(
        private TestCodeGenerator $testCodeGenerator
    ) {
    }

    public function get(
        PhpGenerator $phpGenerator,
        ClassStub $classStub,
        ReflectionMethod $reflectionMethod
    ): string {
        return $this->testCodeGenerator->getMethodCallBody($phpGenerator, $classStub, $reflectionMethod);
    }
}
