<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator\UnitTest\SourceTest\GenericSourceTestGenerator;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;
use Yireo\TestGenerator\Generator\PhpGenerator;
use Yireo\TestGenerator\Generator\TestCodeGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator\ObjectInstantiation;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Test\Unit\Fixture\ConstructorArguments;
use Yireo\TestGenerator\Test\Unit\Fixture\FinalDependency;
use Yireo\TestGenerator\Test\Unit\PhpGeneratorStubFactory;

// @test-generator-skip-override
class ObjectInstantiationTest extends TestCase
{
    public function testCreateGeneratesPlaceholdersForAllParameterTypes(): void
    {
        $phpGenerator = $this->createPhpGenerator();
        $classStub = $this->createClassStub(ConstructorArguments::class);
        $code = $this->createObjectInstantiation()->create($phpGenerator, $classStub);

        $this->assertStringContainsString("\$untyped = null;\n", $code);
        $this->assertStringContainsString("\$string = '';\n", $code);
        $this->assertStringContainsString("\$int = 0;\n", $code);
        $this->assertStringContainsString("\$float = 0.0;\n", $code);
        $this->assertStringContainsString("\$bool = false;\n", $code);
        $this->assertStringContainsString("\$array = [];\n", $code);
        $this->assertStringContainsString("\$nullable = null;\n", $code);
        $this->assertStringContainsString("\$mixed = null;\n", $code);
        $this->assertStringContainsString("\$scalarUnion = '';\n", $code);
        $this->assertStringContainsString(
            "\$classUnion = \$this->createMock(ScopeConfigInterface::class);\n",
            $code
        );
        $this->assertStringContainsString("\$intersection = \$this->createMock(Countable::class);\n", $code);
        $this->assertStringContainsString("\$interface = \$this->createMock(ScopeConfigInterface::class);\n", $code);
        $this->assertStringContainsString("\$final = new FinalDependency;\n", $code);
        $this->assertStringNotContainsString('$optional', $code);
        $this->assertStringNotContainsString('$parameterType', $code);
        $this->assertStringContainsString(
            'return new ConstructorArguments($untyped, $string, $int, $float, $bool, $array, $nullable, $mixed, '
            .'$scalarUnion, $classUnion, $intersection, $interface, $final);',
            $code
        );

        $this->assertCodeIsValidPhp($code);
    }

    public function testCreateAddsUseStatementsForMockedClasses(): void
    {
        $phpGenerator = $this->createPhpGenerator();
        $classStub = $this->createClassStub(ConstructorArguments::class);
        $this->createObjectInstantiation()->create($phpGenerator, $classStub);

        $uses = array_map(fn (string $use) => ltrim($use, '\\'), $phpGenerator->getNamespace()->getUses());
        $this->assertContains(FinalDependency::class, $uses);
        $this->assertContains('Countable', $uses);
        $this->assertContains('Magento\Framework\App\Config\ScopeConfigInterface', $uses);
    }

    public function testCreateWithoutConstructor(): void
    {
        $code = $this->createObjectInstantiation()->create(
            $this->createPhpGenerator(),
            $this->createClassStub(FinalDependency::class)
        );

        $this->assertSame('return new FinalDependency();', $code);
        $this->assertCodeIsValidPhp($code);
    }

    private function assertCodeIsValidPhp(string $code): void
    {
        $tokens = token_get_all('<?php function generated() {'.$code.'}', TOKEN_PARSE);
        $this->assertNotEmpty($tokens);
    }

    private function createObjectInstantiation(): ObjectInstantiation
    {
        return new ObjectInstantiation(new TestCodeGenerator());
    }

    private function createPhpGenerator(): PhpGenerator
    {
        return (new PhpGeneratorStubFactory())->create(
            'DummyTest',
            __NAMESPACE__,
            $this->createMock(WriteInterface::class)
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
