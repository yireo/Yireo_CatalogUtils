import {test, LUMA_THEME} from './lib/catalog-utils';
import {defineCatalogUtilsTests} from './lib/catalog-utils-tests';

test.describe('Catalog Utils (Luma)', function () {
    defineCatalogUtilsTests(LUMA_THEME);
});
