import '@fontsource-variable/bricolage-grotesque';
import '@fontsource/ibm-plex-sans/400.css';
import '@fontsource/ibm-plex-sans/600.css';
import '@fontsource/ibm-plex-mono/400.css';

import Alpine from 'alpinejs';
import pos from './pos';
import purchase from './purchase';

Alpine.data('pos', pos);
Alpine.data('purchase', purchase);

window.Alpine = Alpine;
Alpine.start();
