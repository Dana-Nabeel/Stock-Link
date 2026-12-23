/*
 * The SPA talks to the API with Sanctum's cookie session: it fetches the CSRF cookie once, then sends it back in the
 * X-XSRF-TOKEN header (ADR-0001). Every answer is {code, message, details} in the request language.
 */
let csrfCookie = null;

function ensureCsrfCookie(refresh = false) {
    if (refresh || csrfCookie === null) {
        csrfCookie = fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
    }

    return csrfCookie;
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function send(path, body, language) {
    const response = await fetch(`/api${path}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Accept-Language': language,
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));

    return {
        status: response.status,
        code: data.code ?? null,
        message: data.message ?? '',
        errors: data.details?.errors ?? {},
    };
}

/** POSTs JSON to /api{path}. Network failures come back as {status: 0, code: 'NetworkError'}. */
export async function post(path, body, language) {
    try {
        await ensureCsrfCookie();
        let result = await send(path, body, language);
        if (result.status === 419) {
            await ensureCsrfCookie(true);
            result = await send(path, body, language);
        }

        return result;
    } catch {
        return { status: 0, code: 'NetworkError', message: '', errors: {} };
    }
}

const linkRequests = new Map();

/**
 * Uses an email link once per page load. React runs effects twice in development, and a second POST would find the
 * link already used, so the first request is shared.
 */
export function postLinkOnce(path, token, language) {
    const key = `${path}:${token}`;
    if (!linkRequests.has(key)) {
        linkRequests.set(key, post(path, { token }, language));
    }

    return linkRequests.get(key);
}
