import { createRoot } from 'react-dom/client';
import Swal from 'sweetalert2/dist/sweetalert2.esm.js';
import { NoticeIcon } from '@/components/NotificationItem';
import '../../css/toast.css';

const VISIBLE_FOR = 8_000;

/**
 * One live notification in the corner (ADR-0005), read out at once (role="alert"). `text` can hold words written by
 * another user, so it is only ever set as plain text; `action` and `close` are our own strings.
 */
export function showNotice({ item, text, action, close, onAction }) {
    const rtl = document.documentElement.dir === 'rtl';
    let icon = null;

    Swal.fire({
        toast: true,
        position: rtl ? 'top-left' : 'top-right', // the end side; the library only knows physical corners
        text,
        showConfirmButton: Boolean(action),
        confirmButtonText: action,
        showCloseButton: true,
        closeButtonAriaLabel: close,
        timer: VISIBLE_FOR,
        buttonsStyling: false,
        customClass: {
            container: 'w-full px-3 pt-20 sm:w-100', // under the header, so the bell and its count stay in sight
            popup: 'self-start grid-cols-[auto_minmax(0,1fr)_auto] gap-x-3 rounded-2xl border border-border bg-surface p-4 text-ink shadow-lg motion-reduce:animate-none',
            htmlContainer: 'col-start-2 row-start-1 m-0 p-0 text-start text-label font-bold text-ink',
            actions:
                'col-start-2 row-start-2 m-0 mt-1 h-auto w-auto justify-start justify-self-start p-0 text-label font-medium',
            confirmButton: 'text-accent-ink underline-offset-4 hover:underline',
            closeButton:
                'col-start-3 row-start-1 m-0 size-6 self-start rounded-md font-sans text-lead text-graphite hover:bg-track hover:text-ink',
        },
        willOpen: (toast) => {
            const slot = document.createElement('span');
            slot.className = 'col-start-1 row-span-2 row-start-1 self-start';
            toast.prepend(slot);
            icon = createRoot(slot);
            icon.render(<NoticeIcon item={item} />);
        },
        didOpen: (toast) => {
            // Time to read it: the countdown stops while the pointer or the keyboard is on it.
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
            toast.addEventListener('focusin', Swal.stopTimer);
            toast.addEventListener('focusout', Swal.resumeTimer);
        },
        didDestroy: () => icon?.unmount(),
    }).then((result) => result.isConfirmed && onAction());
}
