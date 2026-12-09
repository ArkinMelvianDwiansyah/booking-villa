/**
 * Wrapper pelacakan iklan (Meta Pixel & GA4) aman terhadap ad-blocker.
 */
export function trackEvent(metaEvent, gaEvent, params = {}) {
    try {
        if (typeof window.fbq === 'function' && metaEvent) {
            window.fbq('track', metaEvent, params);
        }
    } catch (_) {
        // Abaikan bila Meta Pixel diblokir browser
    }

    try {
        if (typeof window.gtag === 'function' && gaEvent) {
            window.gtag('event', gaEvent, params);
        }
    } catch (_) {
        // Abaikan bila GA4 diblokir browser
    }
}

export function trackWaGeneralClick(villaName = '') {
    trackEvent('Contact', 'wa_general_click', {
        content_name: villaName || 'General Inquiry',
    });
}

export function trackBookingDraft({ villaName, total, nights, draftToken }) {
    const payload = {
        content_name: villaName,
        value: Number(total || 0),
        currency: 'IDR',
        num_items: Number(nights || 1),
        draft_id: draftToken,
    };

    trackEvent('InitiateCheckout', 'begin_checkout', payload);
    trackEvent('Lead', 'generate_lead', payload);
}
