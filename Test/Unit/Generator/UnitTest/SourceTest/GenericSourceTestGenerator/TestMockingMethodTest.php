<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\UnitTest\SourceTest\GenericSourceTestGenerator;

use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\TestMockingMethod;
use Yireo\TestGenerator\Model\ClassStub;

// @test-generator-skip-override
class TestMockingMethodTest extends TestCase
{
    public function testGet(): void
    {
        $classStub = $this->createMock(ClassStub::class);
        $classStub->method('getClassName')->willReturn('FooBar');

        $body = (new TestMockingMethod())->get($classStub);

        $this->assertStringContainsString(
            '$fooBar = $this->getMockBuilder(FooBar::class)->disableOriginalConstructor()->getMock();',
            $body
        );
        $this->assertStringContainsString('$this->assertInstanceOf(FooBar::class, $fooBar);', $body);
        $this->assertNotEmpty(token_get_all('<?php '.$body, TOKEN_PARSE));
    }
}
