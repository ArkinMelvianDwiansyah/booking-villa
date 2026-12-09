import Alpine from 'alpinejs';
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
Alpine.start();
