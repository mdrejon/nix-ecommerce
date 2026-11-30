import { onMounted, onUnmounted } from 'vue';
import { asset } from './useAsset';

const refCounts = new Map();
const linkElements = new Map();

function normalizeHref(path) {
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
        return path;
    }
    return asset(path);
}

export function useLegacyStyles(paths = []) {
    const list = Array.isArray(paths) ? paths : [paths];
    const acquired = [];

    onMounted(() => {
        for (const raw of list) {
            if (!raw) {
                continue;
            }
            const href = normalizeHref(raw);
            acquired.push(href);

            const currentCount = refCounts.get(href) ?? 0;
            refCounts.set(href, currentCount + 1);

            if (currentCount === 0 && typeof document !== 'undefined') {
                const existing = document.querySelector(`link[rel="stylesheet"][data-legacy-href="${href}"]`);
                if (existing) {
                    linkElements.set(href, existing);
                } else {
                    const link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.href = href;
                    link.setAttribute('data-legacy', '1');
                    link.setAttribute('data-legacy-href', href);
                    document.head.appendChild(link);
                    linkElements.set(href, link);
                }
            }
        }
    });

    onUnmounted(() => {
        for (const href of acquired) {
            const nextCount = (refCounts.get(href) ?? 1) - 1;
            if (nextCount <= 0) {
                refCounts.delete(href);
                const el = linkElements.get(href);
                if (el && el.parentNode) {
                    el.parentNode.removeChild(el);
                }
                linkElements.delete(href);
            } else {
                refCounts.set(href, nextCount);
            }
        }
    });
}
