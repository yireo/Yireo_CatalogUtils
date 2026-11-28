import {
    test,
    expect,
    configureTheme,
    openPage,
    getCategoryLinks,
    getProductLinks,
    getFirstHref,
} from './catalog-utils';

/**
 * Shared smoke tests for Luma and Hyva: Yireo_CatalogUtils has no frontend output of its own, so these
 * tests verify that the storefront catalog keeps rendering with the module enabled
 */
export function defineCatalogUtilsTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    test('renders the homepage without errors', async function ({page}) {
        await openPage(page, '/');
    });

    test('renders a category page with products without errors', async function ({page}) {
        await openPage(page, '/');
        const categoryHref = await getFirstHref(getCategoryLinks(page), 'category links in the menu');

        await openPage(page, categoryHref);
        await expect(page.locator('h1')).toBeVisible();
        await expect(getProductLinks(page).first()).toBeAttached();
    });

    test('renders a product page without errors', async function ({page}) {
        await openPage(page, '/');
        const categoryHref = await getFirstHref(getCategoryLinks(page), 'category links in the menu');

        await openPage(page, categoryHref);
        const productHref = await getFirstHref(getProductLinks(page), 'products in the category');

        await openPage(page, productHref);
        await expect(page.locator('h1')).toBeVisible();
        await expect(page.locator('form#product_addtocart_form')).toBeAttached();
    });
}
