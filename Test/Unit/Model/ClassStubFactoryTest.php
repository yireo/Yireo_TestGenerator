<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Model;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Model\ClassStubFactory;
use Yireo\TestGenerator\Test\Unit\Stub\ObjectManagerStub;

// @test-generator-skip-override
class ClassStubFactoryTest extends TestCase
{
    public function testCreate()
    {
        $classStub = $this->factory()->create('Yireo_Foobar', '\Yireo\Foobar\Example');
        $this->assertEquals('Yireo_Foobar', $classStub->getModuleName());
    }

    public function testGetModuleName()
    {
        $classStub = $this->factory()->create('Yireo_Foobar', '\Yireo\Foobar\Example');
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo_Foobar', $testClassStub->getModuleName());
    }

    public function testGetFullQualifiedClassName()
    {
        $classStub = $this->factory()->create('Yireo_TestGenerator', '\Yireo\TestGenerator\Some\Example');
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo\TestGenerator\Test\Unit\Some\ExampleTest', $testClassStub->getFullQualifiedClassName());

        $classStub = $this->factory()->create('Yireo_TestGenerator', ClassStub::class);
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo\TestGenerator\Test\Unit\Model\ClassStubTest', $testClassStub->getFullQualifiedClassName());
    }

    public function testGetModuleClassPrefix()
    {
        $classStub = $this->factory()->create('Yireo_Foobar', '\Yireo\Foobar\Some\Example');
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo\Foobar', $testClassStub->getModuleClassPrefix());
    }

    public function testGetNamespace()
    {
        $classStub = $this->factory()->create('Yireo_TestGenerator', '\Yireo\TestGenerator\Some\Example');
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo\TestGenerator\Test\Unit\Some', $testClassStub->getNamespace());

        $classStub = $this->factory()->create('Yireo_TestGenerator', ClassStub::class);
        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertEquals('Yireo\TestGenerator\Test\Unit\Model', $testClassStub->getNamespace());
    }

    public function testGetClassName()
    {
        $classStub = $this->factory()->create('Yireo_TestGenerator', '\Foo\Bar\Some\Example');
        $testClassStub = $this->factory()->createTest($classStub);
        $this->assertEquals('ExampleTest', $testClassStub->getClassName());
    }

    public function testGetRelativeNamespace()
    {
        $classStub = $this->factory()->create('Yireo_TestGenerator', ClassStub::class);
        $testClassStub = $this->factory()->createTest($classStub);
        $this->assertEquals('Test\\Integration\\Model', $testClassStub->getRelativeNamespace());
    }

    public function testCreateTestForClassInModuleRootNamespace()
    {
        $classStub = $this->factory()->create('Yireo_Foobar', 'Yireo\Foobar\Example');

        $testClassStub = $this->factory()->createTest($classStub, 'unit');
        $this->assertSame('Yireo\Foobar\Test\Unit\ExampleTest', $testClassStub->getFullQualifiedClassName());
        $this->assertSame('Test/Unit/ExampleTest.php', $testClassStub->getRelativePath());

        $testClassStub = $this->factory()->createTest($classStub);
        $this->assertSame('Yireo\Foobar\Test\Integration\ExampleTest', $testClassStub->getFullQualifiedClassName());
        $this->assertSame('Test/Integration/ExampleTest.php', $testClassStub->getRelativePath());
    }

    private function factory(): ClassStubFactory
    {
        $objectManager = new ObjectManagerStub();
        $objectManager->set(ComponentRegistrar::class, $this->createMock(ComponentRegistrar::class));
        $objectManager->set(Filesystem::class, $this->createMock(Filesystem::class));

        return new ClassStubFactory($objectManager);
    }
}
