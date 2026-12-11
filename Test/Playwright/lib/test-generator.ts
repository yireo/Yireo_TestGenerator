import {test, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const SECTION_PATH = 'section/yireo_test_generator';
export const FIELD_PREFIX = 'yireo_test_generator_general_';

const env = (name: string): string => (process.env[name] ?? '').trim();

export const adminPath = (): string => env('ADMIN_PATH').replace(/^\/+|\/+$/g, '') || 'admin';

export type AdminUser = {username: string, password: string, email: string, firstname: string, lastname: string};

export type Provider = 'openai' | 'anthropic';

function getAdminUser(theme: string): AdminUser {
    const slug = theme.replace(/[^a-z0-9]+/gi, '_').toLowerCase();
    return {
        username: `testgenerator_${slug}`,
        password: env('TEST_GENERATOR_ADMIN_PASSWORD') || 'P@ssw0rd1234x',
        email: `testgenerator_${slug}@example.com`,
        firstname: 'TestGenerator',
        lastname: slug,
    };
}

/**
 * Configure the storefront theme and a dedicated admin user that only has access to the TestGenerator settings
 */
export async function configure(page: Page, theme: string): Promise<AdminUser> {
    const adminUser = getAdminUser(theme);
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + env('TEST_TOKEN'), {
        form: {
            config: JSON.stringify({
                theme,
                adminUser: {
                    ...adminUser,
                    resources: [
                        'Magento_Backend::admin',
                        'Magento_Backend::dashboard',
                        'Magento_Backend::stores',
                        'Magento_Backend::stores_settings',
                        'Magento_Config::config',
                        'Yireo_TestGenerator::config',
                    ],
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
    expect(data.result?.adminUser?.[0]?.errors ?? [], 'Configure admin user errors').toEqual([]);

    return adminUser;
}

export async function loginAsAdmin(page: Page, adminUser: AdminUser) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(adminUser.username);
    await page.locator('#login').fill(adminUser.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#login'), 'Admin login failed').toHaveCount(0);
}

/**
 * Open the configuration section via links, so that this works with "Add Secret Key to URLs" enabled
 */
export async function openConfigSection(page: Page) {
    if (!page.url().includes('/' + adminPath() + '/')) {
        await page.goto('/' + adminPath() + '/');
    }

    const configLink = page.locator('a[href*="/system_config/"]').first();
    await expect(configLink, 'Configuration link not found').toBeAttached();
    await page.goto((await configLink.getAttribute('href'))!);

    const sectionLink = page.locator(`a[href*="${SECTION_PATH}"]`).first();
    await expect(sectionLink, 'TestGenerator section link not found').toBeAttached();
    await page.goto((await sectionLink.getAttribute('href'))!);

    await expect(page.locator('#config-edit-form'), 'Configuration form').toBeVisible();
    await expandGeneralGroup(page);
}

export async function expandGeneralGroup(page: Page) {
    const group = page.locator('#yireo_test_generator_general');
    if (!await group.isVisible()) {
        await page.locator('#yireo_test_generator_general-head').click();
    }

    await expect(group).toBeVisible();
}

export const field = (page: Page, name: string) => page.locator('#' + FIELD_PREFIX + name);

export const fieldRow = (page: Page, name: string) => page.locator('#row_' + FIELD_PREFIX + name);

/**
 * Wait until RequireJS bound the save button to the form, because an earlier click does not submit anything
 */
export async function waitForSaveButton(page: Page) {
    await page.waitForFunction(() => {
        const jQuery = (window as any).jQuery;
        return !!jQuery
            && !!jQuery('#save').data('ui-button')
            && !!jQuery('#config-edit-form').data('mage-form');
    }, undefined, {timeout: 30000});
}

/**
 * Save the configuration and wait for the page that the save action redirects to
 */
export async function saveConfig(page: Page) {
    await waitForSaveButton(page);
    const saveResponse = page.waitForResponse(response =>
        response.url().includes('/system_config/save') && response.request().method() === 'POST'
    );
    await page.locator('#save').click();
    await saveResponse;
    await page.waitForLoadState('load');
    await expect(page.locator('#messages')).toContainText('You saved the configuration.');
    await expandGeneralGroup(page);
}

export {test, expect};
