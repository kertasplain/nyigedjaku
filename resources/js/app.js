import Alpine from 'alpinejs';

window.Alpine = Alpine;

const applyTheme = (isDark) => {
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
};

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    init() {
        applyTheme(this.dark);
    },
    toggle() {
        this.dark = !this.dark;
        localStorage.setItem('dispuspa-theme', this.dark ? 'dark' : 'light');
        applyTheme(this.dark);
    },
});

Alpine.data('dispuspaMonitoring', (stateElementId) => {
    let initial = {};
    try {
        const stateEl = document.getElementById(stateElementId);
        initial = JSON.parse(stateEl?.textContent || '{}');
    } catch (_) {
        initial = {};
    }

    const initialItems = Array.isArray(initial.items) ? initial.items : [];
    const initialStatus = initial.status || '';

    return {
        items: initialItems,
        allTypeItems: !initialStatus ? [...initialItems] : [],
        hasFullTypeItems: !initialStatus,
        type: initial.type || 'visit',
        status: initialStatus,
        bucketCounts: initial.bucketCounts || { total: 0, terlaksana: 0, menunggu: 0, tolak: 0 },
        typeCounts: initial.typeCounts || { visit: 0, booking: 0 },
        pageUrl: initial.pageUrl || '/monitoring',
        apiUrl: initial.apiUrl || '/monitoring/pengajuan',
        loading: false,
        requestSeq: 0,

        get displayedItems() {
            if (!this.status) {
                return this.items;
            }
            return this.items.filter((item) => item.bucket === this.status);
        },

        get activeStatusLabel() {
            if (this.status === 'terlaksana') return 'Terlaksana';
            if (this.status === 'menunggu') return 'Menunggu';
            if (this.status === 'tolak') return 'Tolak';
            return 'Semua Status';
        },

        buildQueryString(type = this.type, status = this.status) {
            const params = new URLSearchParams();
            params.set('type', type);
            if (status) {
                params.set('status', status);
            }
            return params.toString();
        },

        syncBrowserUrl(qs) {
            try {
                const targetUrl = this.pageUrl + (qs ? `?${qs}` : '');
                window.history.replaceState({}, '', targetUrl);
            } catch (_) {
                // Ignore history errors so filtering always proceeds.
            }
        },

        async fetchItems(allowNavigationFallback = false) {
            const seq = ++this.requestSeq;
            const requestedStatus = this.status;
            const qs = this.buildQueryString(this.type, requestedStatus);

            this.loading = true;
            this.syncBrowserUrl(qs);

            try {
                const res = await fetch(this.apiUrl + (qs ? `?${qs}` : ''), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    cache: 'no-store',
                });

                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }

                const data = await res.json();
                if (seq !== this.requestSeq) {
                    return;
                }

                const fetchedItems = Array.isArray(data.items) ? data.items : [];
                this.items = fetchedItems;

                if (!requestedStatus) {
                    this.allTypeItems = [...fetchedItems];
                    this.hasFullTypeItems = true;
                }

                if (data.bucket_counts) {
                    this.bucketCounts = data.bucket_counts;
                }

                if (data.type_counts) {
                    this.typeCounts = data.type_counts;
                }
            } catch (_) {
                if (allowNavigationFallback) {
                    window.location.href = this.pageUrl + (qs ? `?${qs}` : '');
                }
            } finally {
                if (seq === this.requestSeq) {
                    this.loading = false;
                }
            }
        },

        switchType(newType) {
            if (this.type === newType) {
                return;
            }
            this.type = newType;
            this.status = '';
            this.hasFullTypeItems = false;
            this.allTypeItems = [];
            this.items = [];
            this.fetchItems(true);
        },

        toggleStatus(val) {
            const nextStatus = this.status === val ? '' : val;
            this.status = nextStatus;

            if (this.hasFullTypeItems) {
                this.items = nextStatus
                    ? this.allTypeItems.filter((item) => item.bucket === nextStatus)
                    : [...this.allTypeItems];
            }

            this.fetchItems(false);
        },

        resetFilters() {
            this.status = '';
            if (this.hasFullTypeItems) {
                this.items = [...this.allTypeItems];
            }
            this.fetchItems(false);
        },

        badgeClass(stage) {
            if (stage === 'approved') return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-700/50';
            if (stage === 'in_progress') return 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 dark:ring-sky-700/50';
            if (stage === 'completed') return 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-900/60 dark:text-brand-200 dark:ring-brand-700/50';
            if (stage === 'rejected') return 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-700/50';
            if (stage === 'cancelled') return 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/50';
            return 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-700/50';
        },

        stepClass(item, stepIndex) {
            if (item.stage === 'rejected' || item.stage === 'cancelled') {
                if (stepIndex === 1) return 'bg-brand-600 text-white border-brand-600';
                if (stepIndex === 2) return item.stage === 'rejected' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-500 text-white border-slate-500';
                return 'bg-slate-100 text-slate-400 border-slate-200 dark:bg-slate-800 dark:text-slate-500 dark:border-slate-700';
            }
            if (item.step >= stepIndex) {
                return 'bg-emerald-600 text-white border-emerald-600';
            }
            return 'bg-white text-slate-400 border-slate-300 dark:bg-slate-900 dark:text-slate-500 dark:border-slate-700';
        },

        lineClass(item, afterStep) {
            if (item.stage === 'rejected' || item.stage === 'cancelled') {
                return afterStep === 1 ? (item.stage === 'rejected' ? 'bg-rose-300 dark:bg-rose-800' : 'bg-slate-300 dark:bg-slate-700') : 'bg-slate-200 dark:bg-slate-700';
            }
            return item.step > afterStep ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700';
        },
    };
});

Alpine.data('dispuspaDashboard', (stateElementId) => {
    let initial = {};
    try {
        const stateEl = document.getElementById(stateElementId);
        initial = JSON.parse(stateEl?.textContent || '{}');
    } catch (_) {
        initial = {};
    }

    // Keep FullCalendar instances outside Alpine's reactive Proxy.
    let visitCalendar = null;
    let bookingCalendar = null;

    const initialVisitEvents = Array.isArray(initial.initialVisitEvents) ? initial.initialVisitEvents : [];
    const initialBookingEvents = Array.isArray(initial.initialBookingEvents) ? initial.initialBookingEvents : [];

    return {
        tab: initial.tab === 'bookings' ? 'bookings' : 'visits',
        selectedEvent: null,
        waModalOpen: false,
        waPreferredDate: '',
        waName: '',
        waPhone: '',
        waSubmitting: false,
        waSuccess: '',
        waError: '',
        csWaUrl: initial.csWaUrl || 'https://wa.me/',
        requestLinkUrl: initial.requestLinkUrl || '/pengajuan/kirim-link',
        visitCalendarLoading: true,
        bookingCalendarLoading: false,
        visitCalendarError: '',
        bookingCalendarError: '',
        todayStr: initial.todayStr || '',
        visitWaPhone: initial.visitWaPhone || '',
        bookingWaPhone: initial.bookingWaPhone || '',
        visitOfficerLabel: initial.visitOfficerLabel || 'Customer Service',
        bookingOfficerLabel: initial.bookingOfficerLabel || 'Customer Service',
        appName: initial.appName || 'DISPUSPA Kabupaten Magelang',

        async init() {
            await this.$nextTick();
            await this.ensureVisitCalendar();
            if (this.tab === 'bookings') {
                await this.ensureBookingCalendar();
            }
        },

        async switchTab(next) {
            this.tab = next;
            await this.$nextTick();
            if (next === 'visits') {
                await this.ensureVisitCalendar();
            } else if (next === 'bookings') {
                await this.ensureBookingCalendar();
            }
        },

        async ensureVisitCalendar() {
            if (!visitCalendar) {
                this.visitCalendarLoading = true;
                this.visitCalendarError = '';
                try {
                    visitCalendar = await window.initDispuspaCalendar(
                        'calendar-visits',
                        initial.visitCalendarUrl || '/kalender/kunjungan',
                        {
                            initialDate: this.todayStr || undefined,
                            fallbackEvents: initialVisitEvents,
                            onEventClick: (event) => this.openEvent(event),
                            onDateClick: (dateStr) => this.openDateInquiry('visit', dateStr),
                            onError: (msg) => {
                                this.visitCalendarError = msg || '';
                            },
                        }
                    );
                } finally {
                    this.visitCalendarLoading = false;
                }
            } else {
                requestAnimationFrame(() => visitCalendar.updateSize());
            }
        },

        async ensureBookingCalendar() {
            if (!bookingCalendar) {
                this.bookingCalendarLoading = true;
                this.bookingCalendarError = '';
                try {
                    bookingCalendar = await window.initDispuspaCalendar(
                        'calendar-bookings',
                        initial.bookingCalendarUrl || '/kalender/peminjaman',
                        {
                            initialDate: this.todayStr || undefined,
                            fallbackEvents: initialBookingEvents,
                            onEventClick: (event) => this.openEvent(event),
                            onDateClick: (dateStr) => this.openDateInquiry('booking', dateStr),
                            onError: (msg) => {
                                this.bookingCalendarError = msg || '';
                            },
                        }
                    );
                } finally {
                    this.bookingCalendarLoading = false;
                }
            } else {
                requestAnimationFrame(() => bookingCalendar.updateSize());
            }
        },

        async reloadCalendar(kind) {
            if (kind === 'bookings') {
                this.bookingCalendarError = '';
                if (bookingCalendar) {
                    bookingCalendar.refetchEvents();
                } else {
                    await this.ensureBookingCalendar();
                }
            } else {
                this.visitCalendarError = '';
                if (visitCalendar) {
                    visitCalendar.refetchEvents();
                } else {
                    await this.ensureVisitCalendar();
                }
            }
        },

        openWaRequestModal(preferredDate = '') {
            this.waPreferredDate = preferredDate || '';
            this.waSuccess = '';
            this.waError = '';
            this.waModalOpen = true;
        },

        closeWaRequestModal() {
            this.waModalOpen = false;
        },

        openDateInquiry(serviceType, dateStr) {
            if (!dateStr || (this.todayStr && dateStr < this.todayStr)) {
                return;
            }
            this.openWaRequestModal(dateStr);
        },

        async submitWaRequest() {
            if (this.waSubmitting) {
                return;
            }

            this.waSubmitting = true;
            this.waSuccess = '';
            this.waError = '';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.requestLinkUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        name: this.waName.trim(),
                        phone: this.waPhone.trim(),
                        preferred_date: this.waPreferredDate || null,
                    }),
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.ok) {
                    this.waSuccess = data.message || 'Tautan formulir berhasil dikirim ke WhatsApp Anda melalui GOWA.';
                    this.waName = '';
                    this.waPhone = '';
                } else {
                    if (data.cs_wa_url) {
                        this.csWaUrl = data.cs_wa_url;
                    }
                    const firstFieldError = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : null;
                    this.waError = firstFieldError || data.message || 'Gagal mengirim tautan via GOWA. Silakan coba lagi.';
                }
            } catch (_) {
                this.waError = 'Terjadi gangguan jaringan saat menghubungi server. Silakan coba lagi atau hubungi Customer Service.';
            } finally {
                this.waSubmitting = false;
            }
        },

        openEvent(event) {
            this.selectedEvent = {
                title: event.title,
                ...event.extendedProps,
            };
        },
    };
});

/**
 * Lazily initialize a dedicated FullCalendar instance for DISPUSPA public calendars.
 * FullCalendar is dynamically imported so pages without a calendar stay lightweight.
 */
window.initDispuspaCalendar = async (elementOrId, eventsUrl, optionsOrOnEventClick = {}) => {
    const el = typeof elementOrId === 'string' ? document.getElementById(elementOrId) : elementOrId;
    if (!el) {
        return null;
    }

    const options = typeof optionsOrOnEventClick === 'function'
        ? { onEventClick: optionsOrOnEventClick }
        : (optionsOrOnEventClick || {});

    const [
        { Calendar },
        { default: dayGridPlugin },
        { default: timeGridPlugin },
        { default: listPlugin },
        { default: interactionPlugin },
        { default: idLocale },
    ] = await Promise.all([
        import('@fullcalendar/core'),
        import('@fullcalendar/daygrid'),
        import('@fullcalendar/timegrid'),
        import('@fullcalendar/list'),
        import('@fullcalendar/interaction'),
        import('@fullcalendar/core/locales/id'),
    ]);

    const initialView = window.innerWidth < 640 ? 'listMonth' : 'dayGridMonth';

    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locale: idLocale,
        initialView,
        initialDate: options.initialDate || undefined,
        height: 'auto',
        nowIndicator: true,
        dayMaxEvents: 3,
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        },
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth',
        },
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            week: 'Minggu',
            list: 'Daftar',
        },
        events: async (fetchInfo, successCallback, failureCallback) => {
            const startDate = (fetchInfo.startStr || '').slice(0, 10);
            const endDate = (fetchInfo.endStr || '').slice(0, 10);
            const sep = eventsUrl.includes('?') ? '&' : '?';
            const url = `${eventsUrl}${sep}start=${encodeURIComponent(startDate)}&end=${encodeURIComponent(endDate)}`;

            try {
                const res = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    cache: 'no-store',
                });

                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }

                const data = await res.json();
                if (!Array.isArray(data)) {
                    throw new Error('Format data kalender tidak valid.');
                }

                if (typeof options.onError === 'function') {
                    options.onError('');
                }
                successCallback(data);
            } catch (err) {
                console.error(`Gagal memuat data kalender dari ${url}`, err);

                if (Array.isArray(options.fallbackEvents) && options.fallbackEvents.length > 0) {
                    const filtered = options.fallbackEvents.filter((ev) => {
                        const evDate = ev?.extendedProps?.date || String(ev?.start || '').slice(0, 10);
                        return evDate >= startDate && evDate <= endDate;
                    });
                    if (typeof options.onError === 'function') {
                        options.onError('');
                    }
                    successCallback(filtered);
                    return;
                }

                if (typeof options.onError === 'function') {
                    options.onError('Gagal memuat jadwal kalender. Silakan coba muat ulang.');
                }
                failureCallback(err);
            }
        },
        eventContent: (arg) => {
            const props = arg.event.extendedProps || {};
            let displayTitle = arg.event.title || '';

            if (props.type === 'visit') {
                displayTitle = props.institution || arg.event.title || '';
            } else if (props.type === 'booking') {
                const eventTitle = props.eventTitle || arg.event.title || '';
                displayTitle = props.roomCode && props.roomCode !== '-'
                    ? `[${props.roomCode}] ${eventTitle}`
                    : eventTitle;
            }

            const timeRange = props.timeRange || '';
            const isListView = arg.view.type.startsWith('list');

            const wrapper = document.createElement('div');
            wrapper.className = isListView ? 'dispuspa-fc-list-item' : 'dispuspa-fc-event';

            const titleEl = document.createElement('div');
            titleEl.className = isListView ? 'dispuspa-fc-list-title' : 'dispuspa-fc-event-title';
            titleEl.textContent = displayTitle;
            wrapper.appendChild(titleEl);

            if (timeRange) {
                const timeEl = document.createElement('div');
                timeEl.className = isListView ? 'dispuspa-fc-list-time' : 'dispuspa-fc-event-time';
                timeEl.textContent = isListView && props.type === 'booking' && props.roomName
                    ? `${timeRange} • ${props.roomName}`
                    : timeRange;
                wrapper.appendChild(timeEl);
            }

            return { domNodes: [wrapper] };
        },
        eventClick: (info) => {
            info.jsEvent.preventDefault();
            if (typeof options.onEventClick === 'function') {
                options.onEventClick(info.event);
            }
        },
        dateClick: (info) => {
            if (typeof options.onDateClick === 'function') {
                options.onDateClick(info.dateStr);
            }
        },
        eventDisplay: 'block',
    });

    calendar.render();
    requestAnimationFrame(() => calendar.updateSize());

    return calendar;
};

Alpine.start();
