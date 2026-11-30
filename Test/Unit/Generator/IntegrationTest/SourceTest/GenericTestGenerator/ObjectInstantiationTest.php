<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\IntegrationTest\SourceTest\GenericTestGenerator;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\GenericTestGenerator\ObjectInstantiation;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Test\Unit\PhpGeneratorStubFactory;

// @test-generator-skip-override
class ObjectInstantiationTest extends TestCase
{
    public function testCreate(): void
    {
        $phpGenerator = (new PhpGeneratorStubFactory())->create(
            'FooBarTest',
            __NAMESPACE__,
            $this->createMock(WriteInterface::class)
        );
        $classStub = $this->createMock(ClassStub::class);
        $classStub->method('getClassName')->willReturn('FooBar');

        $body = (new ObjectInstantiation())->create($phpGenerator, $classStub);

        $this->assertSame(
            "\$objectManager = ObjectManager::getInstance();\nreturn \$objectManager->create(FooBar::class);",
            $body
        );
        $this->assertArrayHasKey('ObjectManager', $phpGenerator->getNamespace()->getUses());
        $this->assertSame(ObjectManager::class, ltrim($phpGenerator->getNamespace()->getUses()['ObjectManager'], '\\'));
    }
}
