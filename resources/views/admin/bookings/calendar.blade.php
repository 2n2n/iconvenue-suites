@extends('layouts.admin')
@section('page-title', ($isBookingEntry ?? false) ? 'Create New Booking' : 'Booking Calendar')
@section('main-content')

{{-- Header --}}
<div class="bg-surface rounded-lg shadow-sm border border-line p-5 mb-4">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-fg">
                {{ ($isBookingEntry ?? false) ? 'Select Date to Book' : 'Booking Calendar' }}
            </h2>
            <p class="text-sm text-fg-muted mt-1">
                Click an open date to create a booking. Click a free past date to encode a past event. Click a client name to view booking status and details.
            </p>
        </div>
        @if($isBookingEntry ?? false)
        <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center px-4 py-2 bg-surface-sunken text-fg rounded-lg hover:bg-surface-raised transition text-sm font-medium">
            <x-hi name="list-bullet" class="mr-2" />All Bookings
        </a>
        @endif
    </div>
</div>

{{-- Controls --}}
<div class="flex flex-wrap items-center justify-between gap-4 mb-4">
    <div class="flex items-center gap-2">
        <button id="prevMonth" class="px-3 py-2 bg-surface border rounded-lg hover:bg-surface-sunken transition">
            <x-hi name="chevron-left" />
        </button>
        <h3 id="monthLabel" class="text-xl font-bold text-fg w-44 text-center"></h3>
        <button id="nextMonth" class="px-3 py-2 bg-surface border rounded-lg hover:bg-surface-sunken transition">
            <x-hi name="chevron-right" />
        </button>
        <button id="todayBtn" class="px-3 py-2 bg-accent text-on-accent rounded-lg hover:bg-accent-hover transition text-sm">Today</button>
    </div>

    <div class="flex items-center gap-3 flex-wrap">
        <select id="statusFilter" class="px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent/40">
            <option value="">All Statuses</option>
            <option value="confirmed">Confirmed</option>
            <option value="completed">Completed</option>
            <option value="pending">Pending</option>
        </select>
        <select id="sectionFilter" class="px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-accent/40">
            <option value="">All Sections</option>
            <option value="venue">Venues Only</option>
            <option value="suite">Suites Only</option>
        </select>
        <button onclick="printCalendar()" class="px-3 py-2 bg-surface-raised text-fg rounded-lg hover:bg-surface-raised transition text-sm">
            <x-hi name="printer" class="mr-1" />Print
        </button>
        <button onclick="exportCSV()" class="px-3 py-2 bg-success/15 border border-success/30 text-success rounded-lg hover:bg-success/25 transition text-sm">
            <x-hi name="document-arrow-down" class="mr-1" />Export
        </button>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-4" id="statsBar">
    <div class="bg-surface border border-line rounded-lg shadow p-4 text-center">
        <div class="text-2xl font-bold text-accent" id="statTotal">-</div>
        <div class="text-xs text-fg-muted mt-1">Total Locations</div>
    </div>
    <div class="bg-surface border border-line rounded-lg shadow p-4 text-center">
        <div class="text-2xl font-bold text-success" id="statAvailable">-</div>
        <div class="text-xs text-fg-muted mt-1">Open Days</div>
    </div>
    <div class="bg-surface border border-line rounded-lg shadow p-4 text-center">
        <div class="text-2xl font-bold text-warning" id="statPartial">-</div>
        <div class="text-xs text-fg-muted mt-1">Partial Days</div>
    </div>
    <div class="bg-surface border border-line rounded-lg shadow p-4 text-center">
        <div class="text-2xl font-bold text-danger" id="statOccupied">-</div>
        <div class="text-xs text-fg-muted mt-1">Fully Booked</div>
    </div>
    <div class="bg-surface border border-line rounded-lg shadow p-4 text-center">
        <div class="text-2xl font-bold text-info" id="statRate">-</div>
        <div class="text-xs text-fg-muted mt-1">Occupancy Rate</div>
    </div>
</div>

{{-- Legend --}}
<div class="flex flex-wrap gap-3 mb-4 bg-surface border border-line rounded-lg shadow px-4 py-3">
    <span class="text-xs font-semibold text-fg-muted mr-2 self-center">Legend:</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-success inline-block"></span> Confirmed</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-accent inline-block"></span> Completed</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-warning inline-block"></span> Pending</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-success/10 border border-success/30 inline-block"></span> Available</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-warning/10 border border-warning/30 inline-block"></span> Partially Booked</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-danger/10 border border-danger/30 inline-block"></span> Fully Booked</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-info/10 border border-info/30 inline-block"></span> Today</span>
    <span class="flex items-center gap-1 text-xs"><span class="w-3 h-3 rounded bg-surface-sunken border border-line-strong inline-block"></span> Past date: click to encode{{ auth()->user()->isAdmin() ? '' : ' (needs admin approval)' }}</span>
</div>

<div id="notification" class="hidden mb-3 px-4 py-2 rounded-lg text-sm font-medium"></div>

{{-- Calendar --}}
<div class="bg-surface border border-line rounded-lg shadow overflow-x-auto" id="calendarWrap">
    <div id="calendarLoading" class="py-20 text-center text-fg-subtle">
        <x-hi name="arrow-path" class="animate-spin text-3xl mb-2" />
        <p>Loading calendar...</p>
    </div>
    <table id="calendarTable" class="min-w-full hidden text-xs border-collapse">
        <thead id="calendarHead" class="bg-surface-sunken sticky top-0 z-10"></thead>
        <tbody id="calendarBody"></tbody>
    </table>
</div>

{{-- Booking Detail Card Modal --}}
<div id="bookingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div id="bookingModalCard" class="bg-surface rounded-xl shadow-2xl w-full max-w-md overflow-hidden border-l-4 border-line-strong">
        <div class="flex items-start justify-between px-6 py-4 border-b bg-surface-sunken">
            <div>
                <p class="text-xs text-fg-muted mb-1" id="modalReference">—</p>
                <h3 class="font-bold text-fg text-lg" id="modalClientName">Booking Details</h3>
            </div>
            <button onclick="closeModal()" class="text-fg-subtle hover:text-fg-muted text-xl leading-none mt-1">&times;</button>
        </div>
        <div class="px-6 py-4">
            <div class="flex flex-wrap gap-2 mb-4" id="modalStatusRow"></div>
            <div id="modalBody" class="space-y-3 text-sm"></div>
        </div>
        <div class="px-6 py-4 border-t bg-surface-sunken flex justify-end gap-2">
            <button onclick="closeModal()" class="px-4 py-2 bg-surface border border-line-strong text-fg rounded-lg hover:bg-surface-sunken text-sm">Close</button>
            <a id="modalViewBtn" href="#" class="px-4 py-2 bg-accent text-on-accent rounded-lg hover:bg-accent-hover text-sm">
                <x-hi name="arrow-top-right-on-square" class="mr-1" />View Full Booking
            </a>
        </div>
    </div>
</div>

{{-- Past-date warning (docs/decisions/2026-12-07-encode-past-events.md) --}}
<div id="pastDateWarning" dusk="past-date-warning" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-surface rounded-xl shadow-2xl w-full max-w-md overflow-hidden border-l-4 border-warning">
        <div class="flex items-start justify-between px-6 py-4 border-b bg-warning/10">
            <div>
                <p class="text-xs text-warning mb-1" id="pastDateWarningTarget">—</p>
                <h3 class="font-bold text-warning text-lg"><x-hi name="exclamation-triangle" class="mr-2" />This date has already passed</h3>
            </div>
            <button type="button" onclick="closePastDateWarning()" class="text-fg-subtle hover:text-fg-muted text-xl leading-none mt-1">&times;</button>
        </div>
        <div class="px-6 py-4 space-y-3 text-sm text-fg">
            <p>You are encoding a <strong>past event</strong>.</p>
            @if(auth()->user()->isAdmin())
            <p>It will be recorded as <strong>Completed</strong> and approved under your name ({{ auth()->user()->name }}).</p>
            @else
            <p>It will be saved under your name ({{ auth()->user()->name }}) and needs <strong>admin approval</strong> before it counts as completed.</p>
            @endif
            <p>No emails are sent to the client and no add-on stock is used. The event must have ended before today.</p>
        </div>
        <div class="px-6 py-4 border-t bg-surface-sunken flex justify-end gap-2">
            <button type="button" dusk="past-date-cancel" onclick="closePastDateWarning()" class="px-4 py-2 bg-surface border border-line-strong text-fg rounded-lg hover:bg-surface-sunken text-sm">Cancel</button>
            <a id="pastDateContinue" dusk="past-date-continue" href="#" class="px-4 py-2 bg-warning/15 border border-warning/30 text-warning rounded-lg hover:bg-warning/25 text-sm font-semibold">
                Continue<x-hi name="arrow-right" class="ml-1" />
            </a>
        </div>
    </div>
</div>

<script>
const TODAY = @json(now()->toDateString());
const HIGHLIGHT_VENUE_ID = {{ $highlightVenueId ?? 'null' }};
const CREATE_BOOKING_URL = @json(route('admin.bookings.create'));

let currentYear = {{ date('Y') }};
let currentMonth = {{ date('n') }};
let calendarData = null;
let statusFilter = '';
let sectionFilter = '';
const bookingCache = {};

const statusConfig = {
    confirmed: {
        chip: 'bg-success/15 border border-success/30 text-success',
        badge: 'bg-success/10 text-success',
        border: 'border-success',
        label: 'Confirmed',
    },
    completed: {
        chip: 'bg-accent text-on-accent',
        badge: 'bg-accent/10 text-accent-hover',
        border: 'border-accent',
        label: 'Completed',
    },
    pending: {
        chip: 'bg-warning/15 border border-warning/30 text-warning',
        badge: 'bg-warning/10 text-warning',
        border: 'border-warning',
        label: 'Pending',
    },
};

const payConfig = {
    paid:    { badge: 'bg-success/10 text-success', label: 'Paid' },
    partial: { badge: 'bg-warning/10 text-warning', label: 'Partial' },
    unpaid:  { badge: 'bg-danger/10 text-danger', label: 'Unpaid' },
};

const slotLabels = {
    morning: 'AM',
    afternoon: 'PM',
    evening: 'Eve',
    suite: 'Suite',
    'full-day': 'Full',
};

const slotDisplayLabels = {
    morning: 'Morning',
    afternoon: 'Afternoon',
    evening: 'Evening',
};

function getBookingSlotLabel(booking, venueType) {
    if (venueType === 'suite') {
        return 'Suite';
    }

    const slots = booking.time_slots_raw || [];
    if (!slots.length) {
        return 'Full Day';
    }

    return slots
        .map(slot => slotDisplayLabels[slot] || slot.charAt(0).toUpperCase() + slot.slice(1))
        .join(' · ');
}

function showNotification(msg, type = 'info') {
    const el = document.getElementById('notification');
    el.className = `mb-3 px-4 py-2 rounded-lg text-sm font-medium ${type === 'error' ? 'bg-danger/10 text-danger' : 'bg-info/10 text-accent'}`;
    el.textContent = msg;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 3000);
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

async function loadCalendar() {
    document.getElementById('calendarLoading').classList.remove('hidden');
    document.getElementById('calendarTable').classList.add('hidden');

    try {
        const res = await fetch(`{{ route('admin.bookings.calendar.data') }}?year=${currentYear}&month=${currentMonth}`);
        calendarData = await res.json();
        renderCalendar();
    } catch (e) {
        showNotification('Failed to load calendar data.', 'error');
    }
}

function renderCalendar() {
    const data = calendarData;
    document.getElementById('monthLabel').textContent = data.month_name;

    document.getElementById('statTotal').textContent = data.stats.total_venues;
    document.getElementById('statAvailable').textContent = data.stats.available;
    document.getElementById('statPartial').textContent = data.stats.partial;
    document.getElementById('statOccupied').textContent = data.stats.occupied;
    document.getElementById('statRate').textContent = data.stats.occupancy_rate + '%';

    const venueList = data.venues.filter(v => v.type === 'venue');
    const suiteList = data.venues.filter(v => v.type === 'suite');
    const dayCount = data.days.length;

    const head = document.getElementById('calendarHead');
    head.innerHTML = '';
    let hRow = '<tr><th class="px-3 py-2 text-left text-fg-muted font-semibold border-b border-r bg-surface-sunken sticky left-0 z-20 min-w-36">Location</th>';
    data.days.forEach(d => {
        const todayCls = d.is_today ? 'bg-info/10 text-accent' : d.is_weekend ? 'bg-surface-sunken' : '';
        hRow += `<th class="px-2 py-2 text-center border-b border-r min-w-20 ${todayCls}">
            <div class="font-bold">${d.day}</div>
            <div class="text-fg-subtle font-normal">${d.day_name}</div>
        </th>`;
    });
    head.innerHTML = hRow + '</tr>';

    const body = document.getElementById('calendarBody');
    body.innerHTML = '';
    Object.keys(bookingCache).forEach(key => delete bookingCache[key]);

    if (!sectionFilter || sectionFilter === 'venue') {
        renderSection(body, 'Venues', 'building-office-2', 'venue', venueList, data, dayCount);
    }
    if (!sectionFilter || sectionFilter === 'suite') {
        renderSection(body, 'Suites', 'home-modern', 'suite', suiteList, data, dayCount);
    }

    document.getElementById('calendarLoading').classList.add('hidden');
    document.getElementById('calendarTable').classList.remove('hidden');
}

function renderSection(body, title, icon, type, venues, data, dayCount) {
    if (venues.length === 0) return;

    const sectionIconCls = type === 'venue' ? 'text-accent' : 'text-accent';
    body.innerHTML += `<tr class="section-row">
        <td colspan="${dayCount + 1}" class="px-4 py-2 border-b bg-accent/10 text-accent-hover font-bold text-sm sticky left-0">
            ${heroIcon(icon, 'mr-2 ' + sectionIconCls)}${title}
            <span class="ml-2 text-xs font-normal opacity-75">(${venues.length})</span>
        </td>
    </tr>`;

    venues.forEach(venue => {
        const highlightCls = HIGHLIGHT_VENUE_ID && Number(HIGHLIGHT_VENUE_ID) === venue.id ? 'ring-2 ring-accent/40 ring-inset bg-accent/10' : '';
        let row = `<tr class="hover:bg-surface-sunken transition venue-row ${highlightCls}" data-venue-id="${venue.id}">
            <td class="px-3 py-2 border-b border-r sticky left-0 bg-surface z-10 min-w-36">
                <div class="font-semibold text-fg text-xs">${escapeHtml(venue.name)}</div>
                <div class="text-fg-subtle text-xs capitalize">${venue.type}${venue.room_number ? ' · Room ' + escapeHtml(venue.room_number) : ''} · ${venue.capacity} pax</div>
            </td>`;

        data.days.forEach(d => {
            const venueDay = d.venues[venue.id] || { bookings: [], availability: { status: 'available', can_book: true } };
            const bookings = (venueDay.bookings || []).filter(b => !statusFilter || b.status === statusFilter);
            const availability = venueDay.availability || {};
            row += renderDayCell(d, venue, bookings, availability);
        });

        body.innerHTML += row + '</tr>';
    });
}

function renderDayCell(day, venue, bookings, availability) {
    const todayCls = day.is_today ? 'bg-info/10' : day.is_past ? 'bg-surface-sunken' : '';
    const status = availability.status || 'available';
    // Free past dates are clickable too: they open the past-event warning (docs/decisions/2026-12-07-encode-past-events.md)
    const canBook = !!availability.can_book;
    const isPast = !!day.is_past;

    let bgCls = '';
    if (status === 'partially-booked') bgCls = 'bg-warning/10';
    else if (status === 'fully-booked') bgCls = 'bg-danger/10';
    else if (status === 'available' && canBook) bgCls = isPast ? 'hover:bg-warning/10' : 'hover:bg-success/10';

    let html = `<td dusk="day-${venue.id}-${day.date}" class="px-1 py-1 border-b border-r align-top min-h-12 ${todayCls} ${bgCls} ${canBook ? 'group cursor-pointer' : ''}"`;

    if (canBook) {
        html += ` onclick="openCreateBooking('${day.date}', ${venue.id}, '${escapeHtml(venue.name).replace(/'/g, "\\'")}')"`;
    }

    html += '>';

    if (bookings.length > 0) {
        html += bookings.map(b => {
            const cacheKey = `b-${b.id}-${day.date}-${venue.id}`;
            bookingCache[cacheKey] = { ...b, venue_name: venue.name, cell_date: day.date };
            const cfg = statusConfig[b.status] || { chip: 'bg-surface-raised text-fg', label: b.status };
            const slotLabel = getBookingSlotLabel(b, venue.type);
            const slotHint = b.time_slots ? ` · ${b.time_slots}` : '';
            const firstName = escapeHtml(b.client_name.split(' ')[0]);
            return `<button type="button"
                class="booking-chip w-full text-left ${cfg.chip} rounded px-1.5 py-1 mb-0.5 text-xs leading-tight font-medium hover:opacity-90 hover:shadow-sm transition"
                data-booking-key="${cacheKey}"
                title="Click to view: ${escapeHtml(b.client_name)} · ${escapeHtml(slotLabel)} · ${escapeHtml(b.reference)}${slotHint}">
                <span class="block truncate font-semibold">${firstName}</span>
                <span class="block truncate text-[10px] opacity-90 font-normal">${escapeHtml(slotLabel)}</span>
            </button>`;
        }).join('');
    }

    if (canBook) {
        if (status === 'available' && bookings.length === 0) {
            html += `<div class="text-center py-1">
                <span class="text-fg-subtle group-hover:hidden text-xs">—</span>
                <span class="hidden group-hover:inline-flex items-center justify-center w-full">
                    ${isPast
                        ? `<span class="bg-warning/15 border border-warning/30 text-warning text-xs rounded px-1.5 py-0.5 font-semibold whitespace-nowrap">${heroIcon('arrow-uturn-left', 'text-xs mr-0.5')}Encode</span>`
                        : `<span class="bg-success/15 border border-success/30 text-success text-xs rounded px-1.5 py-0.5 font-semibold whitespace-nowrap">${heroIcon('plus', 'text-xs mr-0.5')}Book</span>`}
                </span>
            </div>`;
        } else if (status === 'partially-booked') {
            const slots = (availability.available_slots || []).map(s => slotLabels[s] || s).join(', ');
            html += `<div class="text-center mt-0.5">
                <span class="hidden group-hover:inline-flex items-center justify-center w-full">
                    <span class="${isPast ? 'bg-warning/15 border border-warning/30' : 'bg-success/15 border border-success/30'} text-fg text-xs rounded px-1 py-0.5 font-semibold whitespace-nowrap" title="Available: ${slots}">
                        ${heroIcon(isPast ? 'arrow-uturn-left' : 'plus', 'text-xs mr-0.5')}${isPast ? 'Encode' : 'Book'}
                    </span>
                </span>
                <span class="text-warning text-[10px] group-hover:hidden">${slots ? '+' + slots : ''}</span>
            </div>`;
        }
    } else if (bookings.length === 0) {
        html += `<div class="text-center py-1"><span class="text-fg-subtle text-xs">—</span></div>`;
    }

    html += '</td>';
    return html;
}

function openModal(b) {
    const status = statusConfig[b.status] || { badge: 'bg-surface-sunken text-fg', border: 'border-line-strong', label: b.status || 'Unknown' };
    const payment = payConfig[b.payment_status] || { badge: 'bg-surface-sunken text-fg', label: b.payment_status || 'Unknown' };

    document.getElementById('modalReference').textContent = b.reference || '—';
    document.getElementById('modalClientName').textContent = b.client_name || 'Booking Details';
    document.getElementById('modalViewBtn').href = `/admin/bookings/${b.id}`;

    const modalCard = document.getElementById('bookingModalCard');
    modalCard.className = `bg-surface rounded-xl shadow-2xl w-full max-w-md overflow-hidden border-l-4 ${status.border}`;

    document.getElementById('modalStatusRow').innerHTML = `
        <span class="px-3 py-1 rounded-full text-xs font-semibold ${status.badge}">
            <span class="inline-block size-1.5 rounded-full bg-current mr-1 align-middle"></span>${status.label}
        </span>
        <span class="px-3 py-1 rounded-full text-xs font-semibold ${payment.badge}">
            Payment: ${payment.label}
        </span>
    `;

    document.getElementById('modalBody').innerHTML = `
        <div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Location</span><span class="font-semibold text-right">${escapeHtml(b.venue_name || '—')}</span></div>
        <div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Email</span><span class="text-right break-all">${escapeHtml(b.client_email || '—')}</span></div>
        <div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Phone</span><span class="text-right">${escapeHtml(b.client_phone)}</span></div>
        <div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Date</span><span class="text-right">${escapeHtml(b.booking_date)}${b.number_of_days > 1 ? ' → ' + escapeHtml(b.end_date) : ''}</span></div>
        <div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Time Slot</span><span class="text-right">${escapeHtml(b.time_slots || 'Full Day')}</span></div>
        ${b.package ? `<div class="flex justify-between gap-4"><span class="text-fg-muted shrink-0">Package</span><span class="text-right">${escapeHtml(b.package)}</span></div>` : ''}
        <div class="flex justify-between gap-4 pt-2 border-t"><span class="text-fg-muted shrink-0">Amount</span><span class="font-bold text-accent text-right">₱${parseFloat(b.total_amount).toLocaleString('en-PH', {minimumFractionDigits:2})}</span></div>
    `;
    document.getElementById('bookingModal').classList.remove('hidden');
}

function openModalByKey(key) {
    const booking = bookingCache[key];
    if (booking) openModal(booking);
}

function closeModal() {
    document.getElementById('bookingModal').classList.add('hidden');
}

function printCalendar() {
    window.print();
}

function exportCSV() {
    if (!calendarData) return;
    const rows = [['Reference','Client','Email','Phone','Location','Type','Date','End Date','Days','Time Slot','Package','Amount','Status','Payment']];
    calendarData.days.forEach(d => {
        calendarData.venues.forEach(v => {
            const venueDay = d.venues[v.id] || { bookings: [] };
            (venueDay.bookings || []).forEach(b => {
                rows.push([b.reference, b.client_name, b.client_email || '', b.client_phone, v.name, v.type,
                    b.booking_date, b.end_date, b.number_of_days, b.time_slots,
                    b.package || '', b.total_amount, b.status, b.payment_status]);
            });
        });
    });
    const csv = rows.map(r => r.map(c => `"${c}"`).join(',')).join('\n');
    const a = document.createElement('a');
    a.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(csv);
    a.download = `bookings-${calendarData.month_name.replace(' ','-')}.csv`;
    a.click();
    showNotification('CSV exported successfully.');
}

/**
 * Opens the booking form for a clicked day. A past date first shows a warning that the entry is a past event:
 * staff entries need admin approval, admin entries are recorded as Completed under the admin's name.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
function openCreateBooking(date, venueId, venueName) {
    const url = `${CREATE_BOOKING_URL}?booking_date=${date}&venue_id=${venueId}`;

    if (date < TODAY) {
        const shown = new Date(date + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        document.getElementById('pastDateWarningTarget').textContent = `${venueName} · ${shown}`;
        document.getElementById('pastDateContinue').href = url;
        document.getElementById('pastDateWarning').classList.remove('hidden');
        return;
    }

    window.location.href = url;
}

/** Closes the past-date warning and stays on the calendar. */
function closePastDateWarning() {
    document.getElementById('pastDateWarning').classList.add('hidden');
}

document.getElementById('prevMonth').addEventListener('click', () => {
    const d = new Date(currentYear, currentMonth - 2);
    currentYear = d.getFullYear(); currentMonth = d.getMonth() + 1;
    loadCalendar();
});
document.getElementById('nextMonth').addEventListener('click', () => {
    const d = new Date(currentYear, currentMonth);
    currentYear = d.getFullYear(); currentMonth = d.getMonth() + 1;
    loadCalendar();
});
document.getElementById('todayBtn').addEventListener('click', () => {
    currentYear = {{ date('Y') }}; currentMonth = {{ date('n') }};
    loadCalendar();
});
document.getElementById('statusFilter').addEventListener('change', e => { statusFilter = e.target.value; if (calendarData) renderCalendar(); });
document.getElementById('sectionFilter').addEventListener('change', e => { sectionFilter = e.target.value; if (calendarData) renderCalendar(); });
document.getElementById('bookingModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });

document.getElementById('calendarBody').addEventListener('click', function(e) {
    const chip = e.target.closest('.booking-chip');
    if (chip) {
        e.preventDefault();
        e.stopPropagation();
        openModalByKey(chip.dataset.bookingKey);
    }
});

loadCalendar();
</script>

<style>
@media print {
    .sidebar, nav, button, select, #statsBar, #notification { display: none !important; }
    #calendarWrap { overflow: visible !important; }
}
.section-row td { position: sticky; left: 0; z-index: 5; }
.booking-chip { cursor: pointer; border: none; display: block; min-width: 0; }
.booking-chip:hover { transform: scale(1.02); }
.booking-chip span { pointer-events: none; }
</style>
@endsection
