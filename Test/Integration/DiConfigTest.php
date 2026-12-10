<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Integration;

use Magento\Config\Model\Config\TypePool;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\ObjectManager\ConfigInterface as ObjectManagerConfig;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;
use Yireo\TestGenerator\Config\Config;
use Yireo\TestGenerator\Console\Command\GenerateCommand;
use Yireo\TestGenerator\Generator\IntegrationTest\AdditionalTest\ModuleTestGenerator;
use Yireo\TestGenerator\Generator\IntegrationTest\AdditionalTestGeneratorListing;
use Yireo\TestGenerator\Generator\IntegrationTest\IntegrationTestGenerator;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\ConfigTestGenerator;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTest\GenericTestGenerator;
use Yireo\TestGenerator\Generator\IntegrationTest\SourceTestGeneratorListing as IntegrationSourceTestGeneratorListing;
use Yireo\TestGenerator\Generator\PhpGenerator;
use Yireo\TestGenerator\Generator\PhpGeneratorInterface;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\AnthropicAiTestGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\GenericSourceTestGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTest\OpenAiTestGenerator;
use Yireo\TestGenerator\Generator\UnitTest\SourceTestGeneratorListing as UnitSourceTestGeneratorListing;
use Yireo\TestGenerator\Generator\UnitTest\UnitTestGenerator;
use Yireo\TestGenerator\Model\ClassStubFactory;
use Yireo\TestGenerator\Utilities\ClassCollector;

// @test-generator-skip-override
final class DiConfigTest extends TestCase
{
    use GetObjectManager;

    public function testPhpGeneratorPreference(): void
    {
        $preference = $this->om()->get(ObjectManagerConfig::class)->getPreference(PhpGeneratorInterface::class);
        $this->assertSame(PhpGenerator::class, $preference);
    }

    public function testCommandIsRegisteredWithLazyGenerators(): void
    {
        $commands = $this->om()->get(CommandListInterface::class)->getCommands();
        $this->assertArrayHasKey('Yireo_TestGenerator::generate', $commands);

        $command = $commands['Yireo_TestGenerator::generate'];
        $this->assertInstanceOf(GenerateCommand::class, $command);
        $this->assertSame('yireo:test:generate', $command->getName());

        $integrationTestGenerator = (new ReflectionProperty(GenerateCommand::class, 'integrationTestGenerator'))->getValue($command);
        $this->assertInstanceOf(IntegrationTestGenerator\Proxy::class, $integrationTestGenerator);

        $unitTestGenerator = (new ReflectionProperty(GenerateCommand::class, 'unitTestGenerator'))->getValue($command);
        $this->assertInstanceOf(UnitTestGenerator\Proxy::class, $unitTestGenerator);
    }

    public function testApiKeysAreSensitive(): void
    {
        $typePool = $this->om()->get(TypePool::class);
        foreach (['openai_api_key', 'anthropic_api_key'] as $field) {
            $path = 'yireo_test_generator/general/'.$field;
            $this->assertTrue($typePool->isPresent($path, TypePool::TYPE_SENSITIVE), $path.' is not sensitive');
        }
    }

    public function testUnitSourceTestGeneratorsAreResolved(): void
    {
        $generators = $this->om()->create(UnitSourceTestGeneratorListing::class)->getGenerators();
        $generatorClasses = array_map(fn (object $generator) => get_class($generator), $generators);

        $this->assertContains(OpenAiTestGenerator::class, $generatorClasses);
        $this->assertContains(AnthropicAiTestGenerator::class, $generatorClasses);
    }

    public function testUnitGeneratorSelectionWithoutAi(): void
    {
        $listing = $this->om()->create(UnitSourceTestGeneratorListing::class);
        $classStub = $this->om()->get(ClassStubFactory::class)->create('Yireo_TestGenerator', ClassCollector::class);

        $this->assertInstanceOf(GenericSourceTestGenerator::class, $listing->selectGenerator($classStub));
        $this->assertInstanceOf(GenericSourceTestGenerator::class, $listing->selectGenerator($classStub, true));
    }

    #[ConfigFixture('yireo_test_generator/general/openai_enabled', '1', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/openai_api_key', 'sk-integration-test', 'store', 'default')]
    public function testUnitGeneratorSelectionWithOpenAi(): void
    {
        $listing = $this->om()->create(UnitSourceTestGeneratorListing::class);
        $classStub = $this->om()->get(ClassStubFactory::class)->create('Yireo_TestGenerator', ClassCollector::class);

        $this->assertInstanceOf(GenericSourceTestGenerator::class, $listing->selectGenerator($classStub));
        $this->assertInstanceOf(OpenAiTestGenerator::class, $listing->selectGenerator($classStub, true));
    }

    #[ConfigFixture('yireo_test_generator/general/openai_enabled', '0', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/anthropic_enabled', '1', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/anthropic_api_key', 'sk-ant-integration-test', 'store', 'default')]
    public function testUnitGeneratorSelectionWithAnthropic(): void
    {
        $listing = $this->om()->create(UnitSourceTestGeneratorListing::class);
        $classStub = $this->om()->get(ClassStubFactory::class)->create('Yireo_TestGenerator', ClassCollector::class);

        $this->assertInstanceOf(AnthropicAiTestGenerator::class, $listing->selectGenerator($classStub, true));
    }

    public function testIntegrationGeneratorSelection(): void
    {
        $listing = $this->om()->create(IntegrationSourceTestGeneratorListing::class);
        $classStubFactory = $this->om()->get(ClassStubFactory::class);

        $configStub = $classStubFactory->create('Yireo_TestGenerator', Config::class);
        $this->assertInstanceOf(ConfigTestGenerator::class, $listing->selectGenerator($configStub));

        $otherStub = $classStubFactory->create('Yireo_TestGenerator', ClassCollector::class);
        $this->assertInstanceOf(GenericTestGenerator::class, $listing->selectGenerator($otherStub));
    }

    public function testAdditionalTestGenerators(): void
    {
        $generators = $this->om()->create(AdditionalTestGeneratorListing::class)->getGenerators();
        $this->assertArrayHasKey('module', $generators);
        $this->assertInstanceOf(ModuleTestGenerator::class, $generators['module']);
    }
}
