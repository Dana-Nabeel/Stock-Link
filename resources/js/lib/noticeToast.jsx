import { createRoot } from 'react-dom/client';
import Swal from 'sweetalert2/dist/sweetalert2.esm.js';
import { NoticeIcon } from '@/components/NotificationItem';
import { noticeParts } from '@/lib/notice';
import '../../css/toast.css';

const VISIBLE_FOR = 8_000;

/** The sentence again, as text nodes: its order reference keeps its direction and never breaks over two lines. */
function keepReferenceWhole(sentence, text) {
    const [before, reference, after] = noticeParts(text);
    if (reference !== '') {
        const whole = document.createElement('span');
        whole.dir = 'ltr';
        whole.className = 'whitespace-nowrap';
        whole.textContent = reference;
        sentence.replaceChildren(before, whole, after);
    }
}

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
        timerProgressBar: true,
        buttonsStyling: false,
        customClass: {
            // Clear of the header, so the bell and its count stay in sight, and in line with the bell as its list is.
            container: 'w-full max-w-92 px-2 pt-24 pb-0 sm:w-100 sm:max-w-none sm:ps-0 sm:pe-12',
            popup: 'self-start grid-cols-[auto_minmax(0,1fr)_auto] gap-x-3 overflow-hidden rounded-2xl border border-border bg-surface p-3 pb-4 text-ink shadow-xl motion-reduce:animate-none',
            htmlContainer: 'col-start-2 row-start-1 m-0 p-0 pt-2 text-start text-label font-bold text-ink',
            actions:
                'col-start-2 row-start-2 m-0 mt-2 h-auto w-auto justify-start justify-self-start p-0 text-label font-bold',
            confirmButton:
                'm-0 rounded-full bg-accent-subtle px-3.5 py-1 text-accent-ink transition-colors hover:bg-accent hover:text-accent-foreground',
            timerProgressBar: 'h-0.75 bg-accent motion-reduce:hidden',
            closeButton:
                'col-start-3 row-start-1 m-0 size-6 self-start rounded-md font-sans text-lead text-graphite hover:bg-track hover:text-ink',
        },
        willOpen: (toast) => {
            const slot = document.createElement('span');
            slot.className = 'col-start-1 row-span-2 row-start-1 self-start';
            toast.prepend(slot);
            keepReferenceWhole(Swal.getHtmlContainer(), text);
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
