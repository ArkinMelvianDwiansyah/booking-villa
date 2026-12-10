import Alpine from 'alpinejs';
import 'leaflet/dist/leaflet.css';
import { registerAdminFileUpload } from './components/admin-file-upload';
import { registerAdminManualBooking } from './components/admin-manual-booking';
import { registerAdminSettings } from './components/admin-settings';
import { registerAdminShell } from './components/admin-shell';
import { registerAdminVillaForm } from './components/admin-villa-form';
import { registerVillaComponents } from './components/villa-booking';
import { trackBookingDraft, trackEvent, trackWaGeneralClick } from './tracking';

window.Alpine = Alpine;
window.villaTrack = {
    event: trackEvent,
    waGeneral: trackWaGeneralClick,
    bookingDraft: trackBookingDraft,
};

Alpine.store('toast', {
    visible: false,
    message: '',
    type: 'info',
    timer: null,
    show(message, type = 'info', duration = 3000) {
        this.message = message;
        this.type = type;
        this.visible = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.visible = false;
        }, duration);
    },
});

registerVillaComponents(Alpine);
registerAdminShell(Alpine);
registerAdminFileUpload(Alpine);
registerAdminManualBooking(Alpine);
registerAdminSettings(Alpine);
registerAdminVillaForm(Alpine);
Alpine.start();
