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
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)->setPostValue([
            'groups' => [
                'general' => [
                    'fields' => [
                        'openai_enabled' => ['value' => '1'],
                        'openai_api_key' => ['value' => 'sk-saved-from-admin'],
                        'openai_model' => ['value' => 'gpt-admin'],
                    ],
                ],
            ],
        ]);
        $this->dispatch(self::SAVE_URI);

        try {
            $this->assertSavedValues();
        } finally {
            $writer = $this->_objectManager->get(WriterInterface::class);
            foreach (['openai_enabled', 'openai_api_key', 'openai_model'] as $field) {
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
