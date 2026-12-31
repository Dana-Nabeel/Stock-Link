import { useSyncExternalStore } from 'react';

const CHECK_EVERY = 30_000;
const gazaDate = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Gaza',
    calendar: 'gregory',
    numberingSystem: 'latn',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
});

/** Today in Gaza as `YYYY-MM-DD`, from the device's clock (Story 17). */
function read() {
    const parts = Object.fromEntries(gazaDate.formatToParts(new Date()).map(({ type, value }) => [type, value]));

    return `${parts.year}-${parts.month}-${parts.day}`;
}

function subscribe(onChange) {
    const timer = window.setInterval(onChange, CHECK_EVERY);
    // A hidden page's timers may be held back, so the day is checked at once when it is shown again.
    document.addEventListener('visibilitychange', onChange);

    return () => {
        window.clearInterval(timer);
        document.removeEventListener('visibilitychange', onChange);
    };
}

/** The current day in Gaza; the component is drawn anew only when the day changes. */
export function useToday() {
    return useSyncExternalStore(subscribe, read);
}
