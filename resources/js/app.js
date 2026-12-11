import './bootstrap';

import Alpine from 'alpinejs';
import './auth-forms';
import cradtTabs from './cradt-tabs';

window.Alpine = Alpine;
Alpine.data('cradtTabs', cradtTabs);

Alpine.start();
import './upload-validation';
import './select-busca';
import './calendario';
