export function safeExternalUrl(url) {
    const raw = String(url ?? '').trim();
    if (!raw) {
        return '#';
    }
    if (raw.startsWith('/') || raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('mailto:') || raw.startsWith('tel:')) {
        return raw;
    }
    return '#';
}

export function appendQuery(baseUrl, params = {}) {
    const url = new URL(baseUrl, typeof window !== 'undefined' ? window.location.origin : 'http://localhost');
    for (const [key, val] of Object.entries(params)) {
        if (val === null || val === undefined || val === '') {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, String(val));
        }
    }
    return url.pathname + url.search;
}
