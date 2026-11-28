import {test, expect, Page, Locator} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

const token = () => process.env.TEST_TOKEN;

const phpErrorMessages = [
    'Fatal error',
    'Uncaught Exception',
    'There has been an error processing your request',
    'Exception printing is disabled by default',
];

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openPage(page: Page, url: string) {
    const response = await page.goto(url, {waitUntil: 'load'});
    expect(response, `Response of ${url}`).not.toBeNull();
    expect(response!.status(), `Status of ${url}`).toBe(200);
    await expectNoPhpErrors(page);
}

export async function expectNoPhpErrors(page: Page) {
    const body = page.locator('body');
    await expect(body).toBeVisible();
    for (const message of phpErrorMessages) {
        await expect(body, `Page ${page.url()} contains "${message}"`).not.toContainText(message);
    }
}

export function getCategoryLinks(page: Page): Locator {
    return page.locator('nav a[href$=".html"]');
}

export function getProductLinks(page: Page): Locator {
    return page.locator('a.product-item-link[href], .product-item a.product-item-photo[href], [data-role=product-list] a[href$=".html"], .products-grid a[href$=".html"]');
}

/**
 * Not filtered on visibility: On the first Luma request after a cache clean, the theme CSS is not compiled yet and
 * the Luma JS hides the menu as if on mobile, while the links are rendered already.
 */
export async function getFirstHref(links: Locator, description: string): Promise<string> {
    const count = await links.count();
    test.skip(count === 0, `No ${description} found (is there catalog data?)`);

    return (await links.first().getAttribute('href')) ?? '';
}

export {test, expect};
