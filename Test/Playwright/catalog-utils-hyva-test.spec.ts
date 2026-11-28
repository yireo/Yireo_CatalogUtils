import {test, HYVA_THEME} from './lib/catalog-utils';
import {defineCatalogUtilsTests} from './lib/catalog-utils-tests';

test.describe('Catalog Utils (Hyva)', function () {
    defineCatalogUtilsTests(HYVA_THEME);
});
