import '../css/app.css';
import Alpine from 'alpinejs';
import { registerCartStore } from './stores/cart';
import { initAnimations } from './animations';
import { initCookieConsent } from './cookie-consent';
import { registerSiteSearch } from './site-search';

window.Alpine = Alpine;

registerCartStore(Alpine);
registerSiteSearch(Alpine);

Alpine.start();

initAnimations();
initCookieConsent();
