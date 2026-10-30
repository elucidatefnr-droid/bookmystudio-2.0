/**
 * StudioHub booking request to WhatsApp handler
 */

document.addEventListener('DOMContentLoaded', () => {
    const notify = (message, type = 'info', duration) => {
        return window.BMSToast?.show(message, type, duration);
    };
    const bookingForm = document.getElementById('bookingCheckoutForm');
    if (!bookingForm) return;

    bookingForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const btn = document.getElementById('requestBookingBtn');
        if (!btn) return;
        const starts = Array.from(bookingForm.querySelectorAll('[name="slot_start[]"]')).map(input => input.value);
        const ends = Array.from(bookingForm.querySelectorAll('[name="slot_end[]"]')).map(input => input.value);
        if (!starts.length || starts.length !== ends.length) {
            notify('Choose at least one available time slot first.', 'warning');
            return;
        }
        const selected = starts.map((start, index) => ({start, end: ends[index]})).sort((a, b) => a.start.localeCompare(b.start));
        const ranges = [];
        selected.forEach(slot => {
            const last = ranges[ranges.length - 1];
            if (last && last.end === slot.start) last.end = slot.end;
            else ranges.push({...slot});
        });
        const originalBtnText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span> Saving booking request...`;

        try {
            const results = [];
            for (const range of ranges) {
                const formData = new FormData(bookingForm);
                formData.delete('slot_start[]');
                formData.delete('slot_end[]');
                formData.set('start_time', range.start);
                formData.set('end_time', range.end);
                const res = await fetch(bookingForm.action, {method: 'POST', body: formData});
                const responseText = await res.text();
                let data;
                try { data = JSON.parse(responseText); }
                catch (parseError) { throw new Error(`The server could not process this booking (HTTP ${res.status}). Please try again.`); }
                if (!res.ok || !data.success) {
                    notify(data.message || 'Could not save the booking request.', 'error');
                    btn.disabled = false;
                    btn.innerHTML = originalBtnText;
                    return;
                }
                results.push(data);
            }

            const whatsappUrls = results.map(result => result.whatsapp_url).filter(Boolean);
            if (whatsappUrls.length) {
                const message = whatsappUrls.length > 1
                    ? `Saved ${results.length} booking requests. Send the first WhatsApp message, then open My Bookings to send the rest.`
                    : 'Booking request saved. Opening WhatsApp so you can contact the studio.';
                notify(message, 'success', 7000);
                window.setTimeout(() => window.location.assign(whatsappUrls[0]), 650);
                return;
            }
            notify('Bookings were saved, but WhatsApp links could not be created. Open My Bookings to view your requests.', 'warning', 7000);
            window.setTimeout(() => window.location.assign(`${window.BMS_BASE_URL || ''}/user/bookings`), 900);

        } catch (err) {
            console.error(err);
            notify('A network error occurred while saving your booking request.', 'error');
            btn.disabled = false;
            btn.innerHTML = originalBtnText;
        }
    });
});
