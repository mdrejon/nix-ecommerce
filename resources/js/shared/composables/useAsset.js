export function asset(path = '') {
    const clean = String(path).replace(/^\/+/, '');
    if (clean.startsWith('http://') || clean.startsWith('https://') || clean.startsWith('//')) {
        return clean;
    }
    const base = (typeof window !== 'undefined' && window.__assetUrl) ? window.__assetUrl.replace(/\/+$/, '') : '';
    return `${base}/${clean}`;
}

export function useAsset() {
    return { asset };
}
