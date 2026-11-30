const STATUS_COLORS = {
    pending: 'info',
    active: 'success',
    grace_period: 'warning',
    expired: 'danger',
    cancelled: 'secondary',
};

const STATUS_LABELS = {
    pending: 'Pending',
    active: 'Active',
    grace_period: 'Grace Period',
    expired: 'Expired',
    cancelled: 'Cancelled',
};

const INTERVAL_LABELS = {
    monthly: 'Month',
    yearly: 'Year',
    lifetime: 'Lifetime',
    custom: 'Custom',
};

/**
 * Label + Bootstrap colour for a vendor subscription status value.
 */
export function subscriptionStatusMeta(status, t = (s) => s) {
    return {
        label: t(STATUS_LABELS[status] || status || '-'),
        color: STATUS_COLORS[status] || 'secondary',
    };
}

export function intervalLabel(interval, t = (s) => s) {
    return t(INTERVAL_LABELS[interval] || interval || '');
}
