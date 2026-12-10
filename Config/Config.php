<?php
declare(strict_types=1);

namespace Yireo\TestGenerator\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public function __construct(
        private ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isOpenAiEnabled(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'yireo_test_generator/general/openai_enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getOpenAiApiKey(): string
    {
        return (string)$this->scopeConfig->getValue(
            'yireo_test_generator/general/openai_api_key',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getOpenAiModel(): string
    {
        return (string)$this->scopeConfig->getValue(
            'yireo_test_generator/general/openai_model',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function isAnthropicEnabled(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'yireo_test_generator/general/anthropic_enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getAnthropicApiKey(): string
    {
        return (string)$this->scopeConfig->getValue(
            'yireo_test_generator/general/anthropic_api_key',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getAnthropicModel(): string
    {
        return (string)$this->scopeConfig->getValue(
            'yireo_test_generator/general/anthropic_model',
            ScopeInterface::SCOPE_STORE
        );
    }
}
