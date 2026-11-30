import {
    test,
    expect,
    configure,
    loginAsAdmin,
    openConfigSection,
    saveConfig,
    field,
    fieldRow,
    Provider,
} from './test-generator';

const PROVIDERS: {provider: Provider, label: string}[] = [
    {provider: 'openai', label: 'OpenAI'},
    {provider: 'anthropic', label: 'Anthropic'},
];

/**
 * Shared test cases for Luma and Hyva, so both storefront themes are covered with the very same assertions
 */
export function defineTestGeneratorTests(theme: string) {
    test('shows the TestGenerator settings in the admin', async function ({page}) {
        const adminUser = await configure(page, theme);
        await loginAsAdmin(page, adminUser);
        await openConfigSection(page);

        await expect(page.locator('#yireo_test_generator_general-head')).toContainText('General Settings');
        await expect(page.locator('.config-nav-block a[href*="section/yireo_test_generator"]'))
            .toContainText('Yireo TestGenerator');

        for (const {provider, label} of PROVIDERS) {
            await expect(fieldRow(page, `${provider}_enabled`)).toContainText(`Enable ${label} API`);
            await expect(fieldRow(page, `${provider}_enabled`))
                .toContainText('When running yireo:test:generate with --ai');
        }
    });

    for (const {provider, label} of PROVIDERS) {
        test(`only shows the ${label} API key and model when ${label} is enabled`, async function ({page}) {
            const adminUser = await configure(page, theme);
            await loginAsAdmin(page, adminUser);
            await openConfigSection(page);

            await field(page, `${provider}_enabled`).selectOption('0');
            await expect(fieldRow(page, `${provider}_api_key`)).toBeHidden();
            await expect(fieldRow(page, `${provider}_model`)).toBeHidden();

            await field(page, `${provider}_enabled`).selectOption('1');
            await expect(fieldRow(page, `${provider}_api_key`)).toBeVisible();
            await expect(fieldRow(page, `${provider}_model`)).toBeVisible();
            await expect(field(page, `${provider}_api_key`)).toHaveAttribute('type', 'password');
        });

        test(`saves the ${label} settings without exposing the API key`, async function ({page}) {
            const adminUser = await configure(page, theme);
            await loginAsAdmin(page, adminUser);
            await openConfigSection(page);

            const apiKey = `sk-playwright-${provider}-${Date.now()}`;
            const model = `${provider}-playwright-model`;

            await field(page, `${provider}_enabled`).selectOption('1');
            await field(page, `${provider}_api_key`).fill(apiKey);
            await field(page, `${provider}_model`).fill(model);
            await saveConfig(page);

            await expect(field(page, `${provider}_enabled`)).toHaveValue('1');
            await expect(field(page, `${provider}_model`)).toHaveValue(model);
            await expect(field(page, `${provider}_api_key`)).not.toHaveValue(apiKey);
            await expect(field(page, `${provider}_api_key`)).toHaveValue(/^\*+$/);
            expect(await page.content()).not.toContain(apiKey);

            await field(page, `${provider}_enabled`).selectOption('0');
            await saveConfig(page);
            await expect(field(page, `${provider}_enabled`)).toHaveValue('0');
        });
    }
}
