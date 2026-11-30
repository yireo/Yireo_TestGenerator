import {test, LUMA_THEME} from './lib/test-generator';
import {defineTestGeneratorTests} from './lib/test-generator-tests';

test.describe('Yireo TestGenerator admin settings (Luma)', function () {
    defineTestGeneratorTests(LUMA_THEME);
});
