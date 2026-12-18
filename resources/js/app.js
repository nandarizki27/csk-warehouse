import './bootstrap';

import Alpine from 'alpinejs';
import rupiah from './rupiah';

window.Alpine = Alpine;

Alpine.plugin(rupiah);
Alpine.start();
