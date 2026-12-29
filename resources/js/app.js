import Alpine from 'alpinejs';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';
import idLocale from '@fullcalendar/core/locales/id';

window.Alpine = Alpine;

/**
 * Initialize a dedicated FullCalendar instance for DISPUSPA public calendars.
 */
window.initDispuspaCalendar = (elementOrId, eventsUrl, onEventClick) => {
    const el = typeof elementOrId === 'string' ? document.getElementById(elementOrId) : elementOrId;
    if (!el) {
        return null;
    }

    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locale: idLocale,
        initialView: 'dayGridMonth',
        height: 'auto',
        nowIndicator: true,
        dayMaxEvents: 3,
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
        eventClick: (info) => {
            info.jsEvent.preventDefault();
            if (typeof onEventClick === 'function') {
                onEventClick(info.event);
            }
        },
        eventDisplay: 'block',
    });

    calendar.render();

    return calendar;
};

Alpine.start();
