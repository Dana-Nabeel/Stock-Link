import { post } from '@/lib/api';

const RESYNC_WITHOUT_SOCKET = 3_000;
const FIRST_RETRY = 5_000;
const LONGEST_RETRY = 60_000;

/** Where Reverb listens, written into the page by the server; null when live delivery is off. */
function liveAddress() {
    const content = document.querySelector('meta[name="live-server"]')?.content;

    return content ? JSON.parse(content) : null;
}

/** Each wait is twice the last, up to a minute, and random within its half, so browsers do not all return at once. */
function retryDelay(attempt) {
    return Math.min(LONGEST_RETRY, FIRST_RETRY * 2 ** attempt) * (0.5 + Math.random() / 2);
}

async function openSocket(address, onRefused) {
    const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);

    return new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: address.key,
        wsHost: address.host,
        wsPort: address.port,
        wssPort: address.port,
        forceTLS: address.tls,
        enabledTransports: ['ws', 'wss'],
        withoutInterceptors: true,
        channelAuthorization: {
            // Through our own helper: it carries the CSRF token and the site's origin, which Sanctum needs.
            customHandler: ({ socketId, channelName }, callback) =>
                post(
                    '/broadcasting/auth',
                    { socket_id: socketId, channel_name: channelName },
                    document.documentElement.lang,
                ).then((answer) => {
                    if (answer.status === 200) {
                        callback(null, answer.data);
                    } else {
                        callback(new Error(`Channel refused (${answer.status})`), null);
                        onRefused(answer.status);
                    }
                }),
        },
    });
}

/**
 * Keeps one private channel open (ADR-0005) and reports to `on`:
 * `up()` each time the channel is subscribed, `down()` when it is lost, `item(event)` for every notification,
 * `late()` when the browser is back online but the socket is not, and `signedOut()` when the session has ended.
 * Returns the function that closes everything.
 */
export function connectLive(channel, on) {
    const address = liveAddress();
    let echo = null;
    let closed = false;
    let attempt = 0;
    let retry = null;
    let resync = null;

    const pusher = () => echo?.connector.pusher;
    const retryLater = () => {
        clearTimeout(retry);
        pusher()?.disconnect();
        retry = setTimeout(() => navigator.onLine && pusher()?.connect(), retryDelay(attempt));
        attempt += 1;
    };
    const offline = () => {
        clearTimeout(retry);
        clearTimeout(resync);
        on.down();
        pusher()?.disconnect();
    };
    const online = () => {
        attempt = 0;
        clearTimeout(retry);
        pusher()?.connect();
        clearTimeout(resync);
        resync = setTimeout(on.late, RESYNC_WITHOUT_SOCKET);
    };

    window.addEventListener('offline', offline);
    window.addEventListener('online', online);

    if (address) {
        openSocket(address, (status) => {
            if (closed) {
                return;
            }
            if (status === 401) {
                on.signedOut();
            } else {
                retryLater();
            }
        })
            .then((opened) => {
                echo = opened;
                if (closed) {
                    echo.disconnect();

                    return;
                }
                pusher().connection.bind('state_change', ({ previous, current }) => {
                    if (previous === 'connected') {
                        on.down();
                    }
                    // Our own disconnect() also ends in "disconnected"; then the browser is offline or a retry is set.
                    if (current === 'unavailable') {
                        retryLater();
                    }
                });
                // The server refused or ended the connection (Pusher codes 4000-4099): the library gives up, we ask
                // again later, and a session that has ended answers 401 there.
                pusher().connection.bind('error', (error) => {
                    const code = error?.data?.code ?? error?.error?.data?.code;
                    if (code >= 4000 && code < 4100) {
                        retryLater();
                    }
                });
                echo.private(channel)
                    .subscribed(() => {
                        attempt = 0;
                        clearTimeout(resync);
                        on.up();
                    })
                    .notification(on.item);
            })
            // The code did not download: the 30-second check carries on alone.
            .catch(() => {});
    }

    return () => {
        closed = true;
        clearTimeout(retry);
        clearTimeout(resync);
        window.removeEventListener('offline', offline);
        window.removeEventListener('online', online);
        echo?.disconnect();
    };
}
