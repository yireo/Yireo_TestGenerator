<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Integration\Console\Command;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;
use Yireo\TestGenerator\Config\Config;
use Yireo\TestGenerator\Console\Command\GenerateCommand;

// @test-generator-skip-override
final class GenerateCommandTest extends TestCase
{
    use GetObjectManager;

    private const MODULE_NAME = 'YireoFixture_TestGeneratorDemo';
    private const NAMESPACE = 'YireoFixture\\TestGeneratorDemo';
    private const MODULE_DIR = 'var/yireo_test_generator_fixture/'.self::MODULE_NAME;

    private const FILES = [
        'etc/module.xml' => <<<'XML'
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:framework:Module/etc/module.xsd">
    <module name="YireoFixture_TestGeneratorDemo">
        <sequence>
            <module name="Magento_Store"/>
        </sequence>
    </module>
</config>
XML,
        'Calculator.php' => <<<'PHP'
<?php declare(strict_types=1);

namespace YireoFixture\TestGeneratorDemo;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Calculator
{
    public function __construct(
        private ScopeConfigInterface $scopeConfig,
        private string $label,
        private int $precision
    ) {
    }

    public function format(float $value): string
    {
        return $this->label.number_format($value, $this->precision);
    }

    public function getScopeConfig(): ScopeConfigInterface
    {
        return $this->scopeConfig;
    }
}
PHP,
        'Model/Greeter.php' => <<<'PHP'
<?php declare(strict_types=1);

namespace YireoFixture\TestGeneratorDemo\Model;

class Greeter
{
    public function greet(string $name, ?string $greeting): ?string
    {
        return ($greeting ?? 'Hello').' '.$name;
    }

    public function getNames(): array
    {
        return [];
    }
}
PHP,
        'Config/Config.php' => <<<'PHP'
<?php declare(strict_types=1);

namespace YireoFixture\TestGeneratorDemo\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public function __construct(
        private ScopeConfigInterface $scopeConfig
    ) {
    }

    public function getFooBar(): string
    {
        return (string)$this->scopeConfig->getValue('foo_bar', ScopeInterface::SCOPE_STORE);
    }
}
PHP,
    ];

    private static bool $autoloaderRegistered = false;

    protected function setUp(): void
    {
        $writer = $this->getWriter();
        if ($writer->isExist(self::MODULE_DIR)) {
            $writer->delete(self::MODULE_DIR);
        }

        foreach (self::FILES as $file => $contents) {
            $writer->writeFile(self::MODULE_DIR.'/'.$file, $contents);
        }

        $modulePath = $this->getModulePath();
        ComponentRegistrar::register(ComponentRegistrar::MODULE, self::MODULE_NAME, $modulePath);

        if (false === self::$autoloaderRegistered) {
            spl_autoload_register(function (string $className) use ($modulePath): void {
                if (false === str_starts_with($className, self::NAMESPACE.'\\')) {
                    return;
                }

                $file = $modulePath.'/'.str_replace('\\', '/', substr($className, strlen(self::NAMESPACE) + 1)).'.php';
                if (is_file($file)) {
                    require_once $file;
                }
            });
            self::$autoloaderRegistered = true;
        }
    }

    protected function tearDown(): void
    {
        $paths = new ReflectionProperty(ComponentRegistrar::class, 'paths');
        $registeredPaths = $paths->getValue();
        unset($registeredPaths[ComponentRegistrar::MODULE][self::MODULE_NAME]);
        $paths->setValue(null, $registeredPaths);

        $writer = $this->getWriter();
        if ($writer->isExist(dirname(self::MODULE_DIR))) {
            $writer->delete(dirname(self::MODULE_DIR));
        }
    }

    public function testUnknownModuleIsRejected(): void
    {
        $commandTester = $this->execute(['moduleName' => 'Yireo_DoesNotExist']);
        $this->assertSame(Command::INVALID, $commandTester->getStatusCode());
        $this->assertStringContainsString('Module name is not registered', $commandTester->getDisplay());
    }

    public function testClassOfOtherModuleIsRejected(): void
    {
        $commandTester = $this->execute([
            'moduleName' => self::MODULE_NAME,
            'className' => Config::class,
            '--type' => 'unit',
        ]);
        $this->assertSame(Command::INVALID, $commandTester->getStatusCode());
        $this->assertStringContainsString('is not a valid class of module', $commandTester->getDisplay());
        $this->assertFalse($this->getWriter()->isExist(self::MODULE_DIR.'/Test'));
    }

    public function testUnsupportedTypeIsRejected(): void
    {
        $commandTester = $this->execute(['moduleName' => self::MODULE_NAME, '--type' => 'functional']);
        $this->assertSame(Command::INVALID, $commandTester->getStatusCode());
        $this->assertStringContainsString('Unsupported type', $commandTester->getDisplay());
    }

    public function testUnitTestForClassInModuleRootNamespace(): void
    {
        $commandTester = $this->execute([
            'moduleName' => self::MODULE_NAME,
            'className' => self::NAMESPACE.'\\Calculator',
            '--type' => 'unit',
        ]);
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());
        $this->assertStringContainsString('Writing Test/Unit/CalculatorTest.php', $commandTester->getDisplay());

        $contents = $this->readGeneratedFile('Test/Unit/CalculatorTest.php');
        $this->assertNotEmpty(token_get_all($contents, TOKEN_PARSE));
        $this->assertStringContainsString('namespace YireoFixture\TestGeneratorDemo\Test\Unit;', $contents);
        $this->assertStringContainsString('final class CalculatorTest extends TestCase', $contents);
        $this->assertStringContainsString('$label = \'\';', $contents);
        $this->assertStringContainsString('$precision = 0;', $contents);
        $this->assertStringContainsString('$actual = $calculator->format($value);', $contents);
        $this->assertFalse($this->getWriter()->isExist(self::MODULE_DIR.'/Test/Unit/YireoFixture'));

        $this->runGeneratedTest(
            $this->getModulePath().'/Test/Unit/CalculatorTest.php',
            self::NAMESPACE.'\\Test\\Unit\\CalculatorTest'
        );
    }

    public function testUnitTestsForAllClasses(): void
    {
        $commandTester = $this->execute(['moduleName' => self::MODULE_NAME, '--type' => 'unit']);
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());

        $files = ['Test/Unit/CalculatorTest.php', 'Test/Unit/Model/GreeterTest.php', 'Test/Unit/Config/ConfigTest.php'];
        foreach ($files as $file) {
            $this->assertNotEmpty(token_get_all($this->readGeneratedFile($file), TOKEN_PARSE), $file);
        }

        $greeterTest = $this->readGeneratedFile('Test/Unit/Model/GreeterTest.php');
        $this->assertStringContainsString('$actual = $greeter->greet($name, $greeting);', $greeterTest);
        $this->assertStringContainsString('$this->assertTrue(is_string($actual) || is_null($actual));', $greeterTest);

        $this->runGeneratedTest(
            $this->getModulePath().'/Test/Unit/Model/GreeterTest.php',
            self::NAMESPACE.'\\Test\\Unit\\Model\\GreeterTest'
        );
    }

    public function testIntegrationTestsForAllClasses(): void
    {
        $commandTester = $this->execute(['moduleName' => self::MODULE_NAME]);
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());

        $moduleTest = $this->readGeneratedFile('Test/Integration/ModuleTest.php');
        $this->assertNotEmpty(token_get_all($moduleTest, TOKEN_PARSE));
        $this->assertStringContainsString('namespace YireoFixture\TestGeneratorDemo\Test\Integration;', $moduleTest);
        $this->assertStringContainsString("'YireoFixture_TestGeneratorDemo',", $moduleTest);
        $this->assertStringContainsString("'Magento_Store',", $moduleTest);

        $configTest = $this->readGeneratedFile('Test/Integration/Config/ConfigTest.php');
        $this->assertNotEmpty(token_get_all($configTest, TOKEN_PARSE));
        $this->assertStringContainsString("#[ConfigFixture('foo_bar', 'todo')]", $configTest);

        $calculatorTest = $this->readGeneratedFile('Test/Integration/CalculatorTest.php');
        $this->assertNotEmpty(token_get_all($calculatorTest, TOKEN_PARSE));
        $this->assertStringContainsString('namespace YireoFixture\TestGeneratorDemo\Test\Integration;', $calculatorTest);
        $this->assertStringContainsString('$value = 0.0;', $calculatorTest);

        $greeterTest = $this->readGeneratedFile('Test/Integration/Model/GreeterTest.php');
        $this->assertNotEmpty(token_get_all($greeterTest, TOKEN_PARSE));
    }

    public function testExistingTestsAreKept(): void
    {
        $this->execute(['moduleName' => self::MODULE_NAME, '--type' => 'unit']);

        $writer = $this->getWriter();
        $writer->writeFile(self::MODULE_DIR.'/Test/Unit/CalculatorTest.php', '<?php // custom');
        $writer->writeFile(
            self::MODULE_DIR.'/Test/Unit/Model/GreeterTest.php',
            "<?php // @test-generator-skip-override"
        );

        $commandTester = $this->execute(['moduleName' => self::MODULE_NAME, '--type' => 'unit']);
        $this->assertStringContainsString(
            'Test for '.self::NAMESPACE.'\\Calculator already exists',
            $commandTester->getDisplay()
        );
        $this->assertSame('<?php // custom', $this->readGeneratedFile('Test/Unit/CalculatorTest.php'));

        $commandTester = $this->execute([
            'moduleName' => self::MODULE_NAME,
            '--type' => 'unit',
            '--override-existing' => '1',
        ]);
        $this->assertStringContainsString(
            'Skipping override for '.self::NAMESPACE.'\\Model\\Greeter',
            $commandTester->getDisplay()
        );
        $this->assertSame(
            '<?php // @test-generator-skip-override',
            $this->readGeneratedFile('Test/Unit/Model/GreeterTest.php')
        );
        $this->assertStringContainsString(
            'final class CalculatorTest',
            $this->readGeneratedFile('Test/Unit/CalculatorTest.php')
        );
    }

    private function execute(array $input): CommandTester
    {
        $commandTester = new CommandTester($this->om()->create(GenerateCommand::class));
        $commandTester->execute($input);

        return $commandTester;
    }

    private function runGeneratedTest(string $file, string $className): void
    {
        require_once $file;
        $this->assertTrue(class_exists($className, false), $className.' is not defined');

        $testMethods = array_filter(
            get_class_methods($className),
            fn (string $methodName) => str_starts_with($methodName, 'test')
        );
        $this->assertNotEmpty($testMethods);

        foreach ($testMethods as $testMethod) {
            $test = new $className($testMethod);
            $test->$testMethod();
        }
    }

    private function readGeneratedFile(string $file): string
    {
        $path = self::MODULE_DIR.'/'.$file;
        $this->assertTrue($this->getWriter()->isExist($path), $file.' was not generated');

        return (string)$this->getWriter()->readFile($path);
    }

    private function getModulePath(): string
    {
        return $this->getWriter()->getAbsolutePath(self::MODULE_DIR);
    }

    private function getWriter(): WriteInterface
    {
        return Bootstrap::getObjectManager()->get(Filesystem::class)->getDirectoryWrite(DirectoryList::ROOT);
    }
}
