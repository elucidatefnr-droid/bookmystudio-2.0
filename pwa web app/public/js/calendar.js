/**
 * StudioHub Availability Calendar Engine
 * Color Codes: Green = Available, Red = Booked, Grey = Blocked
 */

class StudioCalendar {
    constructor(containerId, studioId, openingTime = '08:00', closingTime = '22:00', options = {}) {
        this.container = document.getElementById(containerId);
        this.studioId = studioId;
        this.options = options;
        this.openingHour = parseInt(openingTime.split(':')[0]);
        this.closingHour = parseInt(closingTime.split(':')[0]);
        if (!this.container) return;

        this.selectedDate = new Date().toISOString().split('T')[0];
        this.init();
    }

    async init() {
        this.renderControls();
        await this.loadAvailability(this.selectedDate);
    }

    renderControls() {
        const compact = this.options.compact === true;
        this.container.innerHTML = compact ? `
            <div class="studio-slot-legend mb-2">
                <span><i class="studio-legend-dot available"></i> Available</span>
                <span><i class="studio-legend-dot unavailable"></i> Booked</span>
            </div>
            <div id="slotsContainer" class="slot-grid studio-booking-slots">
                <div class="text-muted small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Loading available times…</div>
            </div>
        ` : `
            <div class="calendar-header mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small fw-bold"><i class="bi bi-calendar-date me-1"></i> Select Booking Date</label>
                        <input type="date" id="calendarDateInput" class="form-control form-control-dark" value="${this.selectedDate}" min="${new Date().toISOString().split('T')[0]}">
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-md-end gap-3 mt-md-4">
                            <span class="d-flex align-items-center gap-1 small text-white-50"><span class="d-inline-block rounded-circle bg-success" style="width:12px;height:12px;"></span> Available</span>
                            <span class="d-flex align-items-center gap-1 small text-white-50"><span class="d-inline-block rounded-circle bg-danger" style="width:12px;height:12px;"></span> Booked</span>
                            <span class="d-flex align-items-center gap-1 small text-white-50"><span class="d-inline-block rounded-circle bg-secondary" style="width:12px;height:12px;"></span> Blocked</span>
                        </div>
                    </div>
                </div>
            </div>
            <div id="slotsContainer" class="slot-grid">
                <div class="text-center py-4 text-white-50"><div class="spinner-border text-primary spinner-border-sm me-2"></div> Loading slot availability...</div>
            </div>
        `;

        const dateInput = document.getElementById(this.options.dateInputId || 'calendarDateInput');
        if (dateInput) {
            if (this.options.compact && dateInput.value) this.selectedDate = dateInput.value;
            dateInput.addEventListener('change', (event) => {
                this.selectedDate = event.target.value;
                if (window.onAvailabilityDateChange) window.onAvailabilityDateChange(this.selectedDate);
                this.loadAvailability(this.selectedDate);
                if (window.updateBookingDate) window.updateBookingDate(this.selectedDate);
            });
        }
    }

    async loadAvailability(dateStr) {
        try {
            const res = await fetch(`${window.BMS_BASE_URL || ''}/api/v1/studios/${this.studioId}/availability?date=${dateStr}`);
            const data = await res.json();
            
            if (!res.ok || !data.success || !data.data) throw new Error(data.message || 'Availability could not be loaded.');
            const booked = data.data.booked || [];
            const blocked = data.data.blocked || [];

            this.renderSlots(booked, blocked);
        } catch (err) {
            console.error(err);
            const slotsContainer = document.getElementById('slotsContainer');
            if (slotsContainer) slotsContainer.innerHTML = '<div class="small text-danger py-2">Times could not be loaded. Please try another date.</div>';
        }
    }

    renderSlots(bookedList, blockedList) {
        const slotsContainer = document.getElementById('slotsContainer');
        slotsContainer.innerHTML = '';

        for (let h = this.openingHour; h < this.closingHour; h++) {
            const startTimeStr = `${String(h).padStart(2, '0')}:00:00`;
            const endTimeStr = `${String(h + 1).padStart(2, '0')}:00:00`;
            const rangeStr = `${String(h).padStart(2, '0')}:00 - ${String(h + 1).padStart(2, '0')}:00`;
            const hour12 = h % 12 || 12;
            const labelStr = this.options.compact ? `${hour12}:00 ${h < 12 ? 'AM' : 'PM'}` : rangeStr;

            let status = 'available';

            // Check if booked
            const isBooked = bookedList.some(b => {
                return (b.start_time <= startTimeStr && b.end_time > startTimeStr);
            });

            // Check if blocked
            const isBlocked = blockedList.some(b => {
                if (!b.start_time) return true; // Full day block
                return (b.start_time <= startTimeStr && b.end_time > startTimeStr);
            });

            if (isBooked) status = 'booked';
            else if (isBlocked) status = 'blocked';

            const slotEl = document.createElement(this.options.compact ? 'button' : 'div');
            if (this.options.compact) slotEl.type = 'button';
            slotEl.className = `slot-btn slot-${status}`;
            slotEl.innerText = labelStr;
            slotEl.title = rangeStr;
            slotEl.dataset.startTime = `${String(h).padStart(2, '0')}:00`;
            slotEl.dataset.endTime = `${String(h + 1).padStart(2, '0')}:00`;
            if (this.options.compact && status !== 'available') slotEl.disabled = true;

            if (status === 'available') {
                slotEl.addEventListener('click', () => {
                    slotEl.classList.toggle('selected');
                    if (window.onSlotSelect) window.onSlotSelect(slotEl.dataset.startTime, slotEl.dataset.endTime);
                });
            }

            slotsContainer.appendChild(slotEl);
        }
    }
}

window.StudioCalendar = StudioCalendar;
