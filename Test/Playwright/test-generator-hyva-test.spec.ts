import {test, HYVA_THEME} from './lib/test-generator';
import {defineTestGeneratorTests} from './lib/test-generator-tests';

test.describe('Yireo TestGenerator admin settings (Hyva)', function () {
    defineTestGeneratorTests(HYVA_THEME);
});
