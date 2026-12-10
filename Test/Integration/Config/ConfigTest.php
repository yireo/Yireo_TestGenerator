<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Integration\Config;

use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;
use Yireo\TestGenerator\Config\Config;

// @test-generator-skip-override
final class ConfigTest extends TestCase
{
    use GetObjectManager;

    public function testDefaults(): void
    {
        $config = $this->om()->create(Config::class);
        $this->assertFalse($config->isOpenAiEnabled());
        $this->assertSame('', $config->getOpenAiApiKey());
        $this->assertSame('gpt-4o', $config->getOpenAiModel());
        $this->assertFalse($config->isAnthropicEnabled());
        $this->assertSame('', $config->getAnthropicApiKey());
        $this->assertSame('claude-sonnet-4-5', $config->getAnthropicModel());
    }

    #[ConfigFixture('yireo_test_generator/general/openai_enabled', '1', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/openai_model', 'gpt-test', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/anthropic_enabled', '1', 'store', 'default')]
    #[ConfigFixture('yireo_test_generator/general/anthropic_model', 'claude-test', 'store', 'default')]
    public function testConfiguredValues(): void
    {
        $config = $this->om()->create(Config::class);
        $this->assertTrue($config->isOpenAiEnabled());
        $this->assertSame('gpt-test', $config->getOpenAiModel());
        $this->assertTrue($config->isAnthropicEnabled());
        $this->assertSame('claude-test', $config->getAnthropicModel());
    }

    #[DbIsolation(true)]
    public function testEncryptedApiKeysAreDecrypted(): void
    {
        $encryptor = $this->om()->get(EncryptorInterface::class);
        $writer = $this->om()->get(WriterInterface::class);
        $writer->save('yireo_test_generator/general/openai_api_key', $encryptor->encrypt('sk-openai-secret'));
        $writer->save('yireo_test_generator/general/anthropic_api_key', $encryptor->encrypt('sk-ant-secret'));
        $this->om()->get(ReinitableConfigInterface::class)->reinit();

        try {
            $config = $this->om()->create(Config::class);
            $this->assertSame('sk-openai-secret', $config->getOpenAiApiKey());
            $this->assertSame('sk-ant-secret', $config->getAnthropicApiKey());
        } finally {
            $writer->delete('yireo_test_generator/general/openai_api_key');
            $writer->delete('yireo_test_generator/general/anthropic_api_key');
            $this->om()->get(ReinitableConfigInterface::class)->reinit();
        }
    }
}
