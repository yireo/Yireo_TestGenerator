<?php declare(strict_types=1);

namespace Yireo\TestGenerator\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Acl\Builder;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;

// @test-generator-skip-override
/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class ConfigSectionTest extends AbstractBackendController
{
    private const SAVE_URI = 'backend/admin/system_config/save/section/yireo_test_generator';

    protected function setUp(): void
    {
        $this->resource = 'Yireo_TestGenerator::config';
        $this->uri = 'backend/admin/system_config/edit/section/yireo_test_generator';
        $this->httpMethod = HttpRequest::METHOD_GET;
        parent::setUp();
    }

    public function testSectionRendersAllFields(): void
    {
        $this->dispatch($this->uri);
        $body = (string)$this->getResponse()->getBody();

        $this->assertStringContainsString('Yireo TestGenerator', $body);
        $this->assertStringContainsString('General Settings', $body);
        foreach ([
            'openai_enabled',
            'openai_api_key',
            'openai_model',
            'anthropic_enabled',
            'anthropic_api_key',
            'anthropic_model',
        ] as $field) {
            $this->assertStringContainsString('id="yireo_test_generator_general_'.$field.'"', $body);
        }
    }

    public function testSavingApiKeyStoresItEncrypted(): void
    {
        $this->postSection('sk-saved-from-admin');

        try {
            $this->assertSavedValues();

            $this->resetRequest();
            $this->postSection('******');
            $this->assertRedirect();
            $encryptor = $this->_objectManager->get(EncryptorInterface::class);
            $apiKey = $this->getRawValue('yireo_test_generator/general/openai_api_key');
            $this->assertSame('sk-saved-from-admin', $encryptor->decrypt($apiKey));
        } finally {
            $writer = $this->_objectManager->get(WriterInterface::class);
            foreach (['openai_enabled', 'openai_api_key', 'openai_model'] as $field) {
                $writer->delete('yireo_test_generator/general/'.$field);
            }

            $this->_objectManager->get(ReinitableConfigInterface::class)->reinit();
        }
    }

    public function testSectionDoesNotRenderDecryptedApiKeys(): void
    {
        $encryptor = $this->_objectManager->get(EncryptorInterface::class);
        $writer = $this->_objectManager->get(WriterInterface::class);
        $writer->save('yireo_test_generator/general/openai_enabled', '1');
        $writer->save('yireo_test_generator/general/openai_api_key', $encryptor->encrypt('sk-openai-hidden'));
        $writer->save('yireo_test_generator/general/anthropic_enabled', '1');
        $writer->save('yireo_test_generator/general/anthropic_api_key', $encryptor->encrypt('sk-ant-hidden'));
        $this->_objectManager->get(ReinitableConfigInterface::class)->reinit();

        try {
            $this->dispatch($this->uri);
            $body = (string)$this->getResponse()->getBody();
            $this->assertStringContainsString('id="yireo_test_generator_general_openai_api_key"', $body);
            $this->assertStringContainsString('id="yireo_test_generator_general_anthropic_api_key"', $body);
            $this->assertStringNotContainsString('sk-openai-hidden', $body);
            $this->assertStringNotContainsString('sk-ant-hidden', $body);
        } finally {
            foreach (['openai_enabled', 'openai_api_key', 'anthropic_enabled', 'anthropic_api_key'] as $field) {
                $writer->delete('yireo_test_generator/general/'.$field);
            }

            $this->_objectManager->get(ReinitableConfigInterface::class)->reinit();
        }
    }

    public function testAclNoAccess(): void
    {
        $this->_objectManager->get(Builder::class)->getAcl()->deny(
            $this->_auth->getUser()->getRoles(),
            $this->resource
        );
        $this->dispatch($this->uri);

        $this->assertRedirect();
        $this->assertStringNotContainsString(
            'yireo_test_generator_general_openai_api_key',
            (string)$this->getResponse()->getBody()
        );
    }

    private function postSection(string $apiKey): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)->setPostValue([
            'groups' => [
                'general' => [
                    'fields' => [
                        'openai_enabled' => ['value' => '1'],
                        'openai_api_key' => ['value' => $apiKey],
                        'openai_model' => ['value' => 'gpt-admin'],
                    ],
                ],
            ],
        ]);
        $this->dispatch(self::SAVE_URI);
    }

    private function assertSavedValues(): void
    {
        $this->assertRedirect();
        $this->assertSessionMessages(
            $this->containsEqual('You saved the configuration.'),
            MessageInterface::TYPE_SUCCESS
        );

        $apiKey = $this->getRawValue('yireo_test_generator/general/openai_api_key');
        $this->assertNotSame('sk-saved-from-admin', $apiKey);
        $encryptor = $this->_objectManager->get(EncryptorInterface::class);
        $this->assertSame('sk-saved-from-admin', $encryptor->decrypt($apiKey));
        $this->assertSame('gpt-admin', $this->getRawValue('yireo_test_generator/general/openai_model'));
    }

    private function getRawValue(string $path): string
    {
        $resource = $this->_objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('core_config_data'), ['value'])
            ->where('path = ?', $path)
            ->where('scope = ?', 'default');

        return (string)$connection->fetchOne($select);
    }
}
