<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\UnitTest\SourceTest;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\PhpGeneratorFactory;
use Yireo\TestGenerator\Generator\TestCodeGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\ObjectInstantiation;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\TestInstantiationMethod;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\TestMethodCallMethod;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\TestMockingMethod;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Test\Unit\Fixture\ChildMethodSignatures;
use Yireo\TestGenerator\Test\Unit\Fixture\ConstructorArguments;
use Yireo\TestGenerator\Test\Unit\PhpGeneratorStubFactory;

// @test-generator-skip-override
class GenericSourceTestGeneratorTest extends TestCase
{
    /**
     * Test the apply method
     */
    public function testApply(): void
    {
        $classStub = $this->createMock(ClassStub::class);

        $generator = new GenericSourceTestGenerator(
            $this->createMock(ObjectInstantiation::class),
            $this->createMock(TestMockingMethod::class),
            $this->createMock(TestInstantiationMethod::class),
            $this->createMock(TestMethodCallMethod::class),
            $this->createMock(PhpGeneratorFactory::class)
        );

        $result = $generator->apply($classStub);

        $this->assertTrue($result);
    }

    /**
     * Test the generate method
     */
    public function testGenerate(): void
    {
        $classStub = $this->createMock(ClassStub::class);
        $classStub->method('getClassName')->willReturn('TestClass');
        $classStub->method('getFullQualifiedClassName')->willReturn(__CLASS__);

        $testClassStub = $this->createMock(ClassStub::class);

        $phpGenerator = (new PhpGeneratorStubFactory())->create(
            'TestClass',
            __NAMESPACE__,
            $this->createMock(WriteInterface::class)
        );

        $phpGeneratorFactory = $this->createMock(PhpGeneratorFactory::class);
        $phpGeneratorFactory->method('create')->willReturn($phpGenerator);

        $objectInstantiation = $this->createMock(ObjectInstantiation::class);
        $objectInstantiation->method('create')->willReturn('return new TestClass();');

        $testMockingMethod = $this->createMock(TestMockingMethod::class);
        $testMockingMethod->method('get')->willReturn('// mocking');

        $testInstantiationMethod = $this->createMock(TestInstantiationMethod::class);
        $testInstantiationMethod->method('get')->willReturn('// instantiation');

        $testMethodCallMethod = $this->createMock(TestMethodCallMethod::class);
        $testMethodCallMethod->method('get')->willReturn('// method call');

        $generator = new GenericSourceTestGenerator(
            $objectInstantiation,
            $testMockingMethod,
            $testInstantiationMethod,
            $testMethodCallMethod,
            $phpGeneratorFactory
        );
        $result = $generator->generate($classStub, $testClassStub);

        $this->assertSame($phpGenerator, $result);

        $classType = $phpGenerator->getClassType();
        $this->assertTrue($classType->hasMethod('testMocking'));
        $this->assertTrue($classType->hasMethod('testInstantiation'));
        $this->assertTrue($classType->hasMethod('testTestApply'));
        $this->assertTrue($classType->hasMethod('getInstance'));
    }

    public function testGenerateWithRealDependenciesCreatesValidTestClass(): void
    {
        $output = $this->createRealGenerator()->generate(
            $this->createClassStub(ChildMethodSignatures::class),
            $this->createClassStub('Yireo\TestGenerator\Test\Unit\Fixture\ChildMethodSignaturesTest')
        )->output();

        $this->assertNotEmpty(token_get_all($output, TOKEN_PARSE));
        $this->assertStringContainsString('namespace Yireo\TestGenerator\Test\Unit\Fixture;', $output);
        $this->assertStringContainsString('final class ChildMethodSignaturesTest extends TestCase', $output);
        $this->assertStringContainsString('public function testMocking(): void', $output);
        $this->assertStringContainsString('public function testInstantiation(): void', $output);
        $this->assertStringContainsString('public function testGetChild(): void', $output);
        $this->assertStringContainsString('$number = 0;', $output);
        $this->assertStringContainsString('$actual = $childMethodSignatures->getChild($number);', $output);
        $this->assertStringContainsString('$this->assertIsInt($actual);', $output);
        $this->assertStringNotContainsString('testGetProtected', $output);
        $this->assertStringNotContainsString('testGetDouble', $output);
        $this->assertStringNotContainsString('testGetString', $output);
        $this->assertStringNotContainsString('test__construct', $output);
        $this->assertStringNotContainsString('assertInstanceOf($expected', $output);
    }

    public function testGenerateWithConstructorArgumentsCreatesValidTestClass(): void
    {
        $output = $this->createRealGenerator()->generate(
            $this->createClassStub(ConstructorArguments::class),
            $this->createClassStub('Yireo\TestGenerator\Test\Unit\Fixture\ConstructorArgumentsTest')
        )->output();

        $this->assertNotEmpty(token_get_all($output, TOKEN_PARSE));
        $this->assertStringContainsString('$string = \'\';', $output);
        $this->assertStringContainsString('public function testGetString(): void', $output);
        $this->assertStringNotContainsString('$parameterType', $output);
    }

    private function createRealGenerator(): GenericSourceTestGenerator
    {
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($this->createMock(WriteInterface::class));
        $testCodeGenerator = new TestCodeGenerator();

        return new GenericSourceTestGenerator(
            new ObjectInstantiation($testCodeGenerator),
            new TestMockingMethod(),
            new TestInstantiationMethod(),
            new TestMethodCallMethod($testCodeGenerator),
            new PhpGeneratorFactory($this->createMock(DirectoryList::class), $filesystem)
        );
    }

    private function createClassStub(string $className): ClassStub
    {
        return new ClassStub(
            $this->createMock(ComponentRegistrar::class),
            $this->createMock(Filesystem::class),
            'Yireo_TestGenerator',
            $className
        );
    }
}
