<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\UnitTest\SourceTest\GenericSourceTestGenerator;

use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\TestInstantiationMethod;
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
        $this->assertNotEmpty(token_get_all('<?php '.$body, TOKEN_PARSE));
    }
}
