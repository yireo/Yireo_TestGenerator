<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\IntegrationTest\SourceTest\GenericTestGenerator;

use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\GenericTestGenerator\TestInstantiationMethod;
use Yireo\TestGenerator\Model\ClassStub;

// @test-generator-skip-override
class TestInstantiationMethodTest extends TestCase
{
    public function testGet(): void
    {
        $classStub = $this->createMock(ClassStub::class);
        $classStub->method('getClassName')->willReturn('FooBar');

        $body = (new TestInstantiationMethod())->get($classStub);

        $this->assertSame(
            "\$fooBar = \$this->getInstance();\n\$this->assertInstanceOf(FooBar::class, \$fooBar);",
            $body
        );
    }
}
