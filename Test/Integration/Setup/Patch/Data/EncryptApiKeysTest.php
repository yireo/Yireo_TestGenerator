<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Integration\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;
use Yireo\TestGenerator\Setup\Patch\Data\EncryptApiKeys;

// @test-generator-skip-override
final class EncryptApiKeysTest extends TestCase
{
    use GetObjectManager;

    private const OPENAI_PATH = 'yireo_test_generator/general/openai_api_key';
    private const ANTHROPIC_PATH = 'yireo_test_generator/general/anthropic_api_key';
    private const OTHER_PATH = 'yireo_test_generator/general/openai_model';

    #[DbIsolation(true)]
    public function testApplyEncryptsPlaintextApiKeysOnly(): void
    {
        $encryptor = $this->om()->get(EncryptorInterface::class);
        $alreadyEncrypted = $encryptor->encrypt('sk-ant-already-encrypted');

        $this->saveRawValue(self::OPENAI_PATH, 'sk-openai-plaintext');
        $this->saveRawValue(self::OPENAI_PATH, '', 'websites', 1);
        $this->saveRawValue(self::ANTHROPIC_PATH, $alreadyEncrypted);
        $this->saveRawValue(self::OTHER_PATH, 'gpt-plaintext');

        $patch = $this->om()->create(EncryptApiKeys::class);
        $this->assertSame($patch, $patch->apply());

        $openAiValue = $this->getRawValue(self::OPENAI_PATH);
        $this->assertNotSame('sk-openai-plaintext', $openAiValue);
        $this->assertMatchesRegularExpression('/^\d+:\d+:\S+$/', $openAiValue);
        $this->assertSame('sk-openai-plaintext', $encryptor->decrypt($openAiValue));

        $this->assertSame('', $this->getRawValue(self::OPENAI_PATH, 'websites', 1));
        $this->assertSame($alreadyEncrypted, $this->getRawValue(self::ANTHROPIC_PATH));
        $this->assertSame('gpt-plaintext', $this->getRawValue(self::OTHER_PATH));
    }

    public function testPatchMetadata(): void
    {
        $this->assertSame([], EncryptApiKeys::getDependencies());
        $this->assertSame([], $this->om()->create(EncryptApiKeys::class)->getAliases());
    }

    private function saveRawValue(string $path, string $value, string $scope = 'default', int $scopeId = 0): void
    {
        $resource = $this->om()->get(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('core_config_data'),
            ['scope' => $scope, 'scope_id' => $scopeId, 'path' => $path, 'value' => $value],
            ['value']
        );
    }

    private function getRawValue(string $path, string $scope = 'default', int $scopeId = 0): string
    {
        $resource = $this->om()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('core_config_data'), ['value'])
            ->where('path = ?', $path)
            ->where('scope = ?', $scope)
            ->where('scope_id = ?', $scopeId);

        return (string)$connection->fetchOne($select);
    }
}
