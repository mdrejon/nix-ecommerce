import dayjs from 'dayjs';

const PHP_TO_DAYJS_FORMAT = {
    'd M Y': 'DD MMM YYYY',
    'Y-m-d': 'YYYY-MM-DD',
    'd/m/Y': 'DD/MM/YYYY',
    'm/d/Y': 'MM/DD/YYYY',
    'M d, Y': 'MMM DD, YYYY',
    'd-m-Y': 'DD-MM-YYYY',
};

export function formatDate(value, pattern = null) {
    if (!value) {
        return '—';
    }
    const parsed = dayjs(value);
    if (!parsed.isValid()) {
        return String(value);
    }
    const fmt = pattern ? (PHP_TO_DAYJS_FORMAT[pattern] ?? pattern) : 'DD MMM YYYY';
    return parsed.format(fmt);
}

export function formatDateTime(value) {
    return formatDate(value, 'DD MMM YYYY, HH:mm');
}

export function truncate(text, length = 80) {
    const str = String(text ?? '');
    return str.length > length ? `${str.slice(0, length).trimEnd()}…` : str;
}

export function formatFileSize(bytes) {
    const num = Number(bytes) || 0;
    if (num < 1024) {
        return `${num} B`;
    }
    if (num < 1024 * 1024) {
        return `${(num / 1024).toFixed(1)} KB`;
    }
    return `${(num / (1024 * 1024)).toFixed(1)} MB`;
}
