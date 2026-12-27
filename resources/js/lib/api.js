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

async function send(path, body, language, method = 'POST', headers = {}) {
    const response = await fetch(`/api${path}`, {
        method,
        credentials: 'same-origin',
        // Pages send no referrer (spec 4.1 "Headers"), so a same-site GET would carry neither Origin nor Referer and
        // Sanctum would not see it as the SPA. API calls send the site's origin alone, never the page's path.
        referrerPolicy: 'origin',
        headers: {
            Accept: 'application/json',
            'Accept-Language': language,
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
            ...headers,
        },
        body: method === 'GET' ? undefined : JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));

    return {
        status: response.status,
        code: data.code ?? null,
        message: data.message ?? '',
        errors: data.details?.errors ?? {},
        data,
    };
}

/**
 * Sends JSON to /api{path} with a state-changing method (POST, PATCH). An expired CSRF cookie is fetched again once.
 * `headers` adds to the usual ones. Network failures come back as {status: 0, code: 'NetworkError'}.
 */
export async function request(method, path, body, language, headers = {}) {
    try {
        await ensureCsrfCookie();
        let result = await send(path, body, language, method, headers);
        if (result.status === 419) {
            await ensureCsrfCookie(true);
            result = await send(path, body, language, method, headers);
        }

        return result;
    } catch {
        return { status: 0, code: 'NetworkError', message: '', errors: {}, data: {} };
    }
}

/** POSTs JSON to /api{path}. */
export function post(path, body, language) {
    return request('POST', path, body, language);
}

/** GETs /api{path}; the answer's body is in `data`. Network failures come back as {status: 0, code: 'NetworkError'}. */
export async function get(path, language) {
    try {
        return await send(path, null, language, 'GET');
    } catch {
        return { status: 0, code: 'NetworkError', message: '', errors: {}, data: {} };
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
