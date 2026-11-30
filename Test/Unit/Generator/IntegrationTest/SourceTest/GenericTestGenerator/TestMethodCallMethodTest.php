<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\IntegrationTest\SourceTest\GenericTestGenerator;

use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Yireo\TestGenerator\Generator\TestCodeGenerator;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\GenericTestGenerator\TestMethodCallMethod;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Test\Unit\Fixture\MethodSignatures;
use Yireo\TestGenerator\Test\Unit\PhpGeneratorStubFactory;

// @test-generator-skip-override
class TestMethodCallMethodTest extends TestCase
{
    public function testGetDelegatesToTestCodeGenerator(): void
    {
        $phpGenerator = (new PhpGeneratorStubFactory())->create(
            'MethodSignaturesTest',
            __NAMESPACE__,
            $this->createMock(WriteInterface::class)
        );
        $classStub = $this->createMock(ClassStub::class);
        $reflectionMethod = new ReflectionMethod(MethodSignatures::class, 'getString');

        $testCodeGenerator = $this->createMock(TestCodeGenerator::class);
        $testCodeGenerator->expects($this->once())
            ->method('getMethodCallBody')
            ->with($phpGenerator, $classStub, $reflectionMethod)
            ->willReturn('$this->assertTrue(true);');

        $testMethodCallMethod = new TestMethodCallMethod($testCodeGenerator);
        $this->assertSame(
            '$this->assertTrue(true);',
            $testMethodCallMethod->get($phpGenerator, $classStub, $reflectionMethod)
        );
    }
}
