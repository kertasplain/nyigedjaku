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
        events: {
            url: eventsUrl,
            failure: () => {
                console.error(`Gagal memuat data kalender dari ${eventsUrl}`);
            },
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

    return calendar;
};

Alpine.start();
