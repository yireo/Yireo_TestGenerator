<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Unit\Generator;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionParameter;
use Yireo\TestGenerator\Generator\PhpGenerator;
use Yireo\TestGenerator\Generator\TestCodeGenerator;
use Yireo\TestGenerator\Model\ClassStub;
use Yireo\TestGenerator\Test\Unit\Fixture\ConstructorArguments;
use Yireo\TestGenerator\Test\Unit\Fixture\MethodSignatures;
use Yireo\TestGenerator\Test\Unit\PhpGeneratorStubFactory;

// @test-generator-skip-override
class TestCodeGeneratorTest extends TestCase
{
    /**
     * @dataProvider getArgumentProvider
     */
    #[DataProvider('getArgumentProvider')]
    public function testGetArgument(string $parameterName, string $expected): void
    {
        $reflectionParameter = new ReflectionParameter([ConstructorArguments::class, '__construct'], $parameterName);
        $actual = (new TestCodeGenerator())->getArgument($this->createPhpGenerator(), $reflectionParameter);
        $this->assertSame($expected, $actual);
    }

    public static function getArgumentProvider(): array
    {
        return [
            ['untyped', 'null'],
            ['string', "''"],
            ['int', '0'],
            ['float', '0.0'],
            ['bool', 'false'],
            ['array', '[]'],
            ['nullable', 'null'],
            ['mixed', 'null'],
            ['scalarUnion', "''"],
            ['classUnion', '$this->createMock(ScopeConfigInterface::class)'],
            ['intersection', '$this->createMock(Countable::class)'],
            ['interface', '$this->createMock(ScopeConfigInterface::class)'],
            ['final', 'new FinalDependency'],
        ];
    }

    /**
     * @dataProvider getMethodCallBodyProvider
     */
    #[DataProvider('getMethodCallBodyProvider')]
    public function testGetMethodCallBody(string $methodName, string $expected): void
    {
        $body = (new TestCodeGenerator())->getMethodCallBody(
            $this->createPhpGenerator(),
            $this->createClassStub(),
            new ReflectionMethod(MethodSignatures::class, $methodName)
        );

        $this->assertSame($expected, $body);
        $this->assertCodeIsValidPhp($body);
    }

    public static function getMethodCallBodyProvider(): array
    {
        $instance = '$methodSignatures = $this->getInstance();';

        return [
            'string' => ['getString', $instance."\n"
                .'$actual = $methodSignatures->getString();'."\n"
                .'$this->assertIsString($actual);'],
            'nullable' => ['getNullableString', $instance."\n"
                .'$actual = $methodSignatures->getNullableString();'."\n"
                .'$this->assertTrue(is_string($actual) || is_null($actual));'],
            'self' => ['getSelf', $instance."\n"
                .'$actual = $methodSignatures->getSelf();'."\n"
                .'$this->assertInstanceOf(MethodSignatures::class, $actual);'],
            'static' => ['getStatic', $instance."\n"
                .'$actual = $methodSignatures->getStatic();'."\n"
                .'$this->assertInstanceOf(MethodSignatures::class, $actual);'],
            'final' => ['getFinal', $instance."\n"
                .'$actual = $methodSignatures->getFinal();'."\n"
                .'$this->assertInstanceOf(FinalDependency::class, $actual);'],
            'union' => ['getUnion', $instance."\n"
                .'$actual = $methodSignatures->getUnion();'."\n"
                .'$this->assertTrue(is_string($actual) || is_int($actual));'],
            'nullable union' => ['getNullableUnion', $instance."\n"
                .'$actual = $methodSignatures->getNullableUnion();'."\n"
                .'$this->assertTrue($actual instanceof FinalDependency || is_array($actual) || is_null($actual));'],
            'void' => ['getVoid', $instance."\n"
                .'$actual = $methodSignatures->getVoid();'."\n"
                .'$this->assertNull($actual);'],
            'false' => ['getFalse', $instance."\n"
                .'$actual = $methodSignatures->getFalse();'."\n"
                .'$this->assertFalse($actual);'],
            'mixed' => ['getMixed', $instance."\n"
                .'$this->expectNotToPerformAssertions();'."\n"
                .'$methodSignatures->getMixed();'],
            'untyped' => ['getUntyped', $instance."\n"
                .'$this->expectNotToPerformAssertions();'."\n"
                .'$methodSignatures->getUntyped();'],
            'never' => ['fail', $instance."\n"
                .'$this->expectException(\Throwable::class);'."\n"
                .'$actual = $methodSignatures->fail();'],
            'arguments' => ['withArguments', '$name = \'\';'."\n"
                .'$config = $this->createMock(ScopeConfigInterface::class);'."\n"
                .'$count = null;'."\n"
                .'$items = [];'."\n"
                .'$actualArgument = null;'."\n"
                .$instance."\n"
                .'$actual = $methodSignatures->withArguments($name, $config, $count, $items, $actualArgument);'."\n"
                .'$this->assertIsBool($actual);'],
        ];
    }

    public function testGetMethodCallBodyAddsUseStatements(): void
    {
        $phpGenerator = $this->createPhpGenerator();
        $testCodeGenerator = new TestCodeGenerator();
        foreach (['getSelf', 'getFinal', 'withArguments'] as $methodName) {
            $testCodeGenerator->getMethodCallBody(
                $phpGenerator,
                $this->createClassStub(),
                new ReflectionMethod(MethodSignatures::class, $methodName)
            );
        }

        $uses = array_map(fn (string $use) => ltrim($use, '\\'), $phpGenerator->getNamespace()->getUses());
        $this->assertContains(MethodSignatures::class, $uses);
        $this->assertContains('Yireo\TestGenerator\Test\Unit\Fixture\FinalDependency', $uses);
        $this->assertContains('Magento\Framework\App\Config\ScopeConfigInterface', $uses);
    }

    private function assertCodeIsValidPhp(string $code): void
    {
        $tokens = token_get_all('<?php function generated() {'.$code.'}', TOKEN_PARSE);
        $this->assertNotEmpty($tokens);
    }

    private function createPhpGenerator(): PhpGenerator
    {
        return (new PhpGeneratorStubFactory())->create(
            'MethodSignaturesTest',
            __NAMESPACE__,
            $this->createMock(WriteInterface::class)
        );
    }

    private function createClassStub(): ClassStub
    {
        return new ClassStub(
            $this->createMock(ComponentRegistrar::class),
            $this->createMock(Filesystem::class),
            'Yireo_TestGenerator',
            MethodSignatures::class
        );
    }
}
