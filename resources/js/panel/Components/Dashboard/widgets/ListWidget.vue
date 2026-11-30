<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';

defineProps({
    component: { type: String, required: true },
    panel: { type: String, default: 'admin' },
    data: { type: Object, default: () => ({ items: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

function safeRoute(name, param) {
    try {
        return route(name, param);
    } catch {
        return '#';
    }
}
</script>

<template>
    <div v-if="!(data.items || []).length" class="text-muted small text-center py-4">
        {{ t('No records found.') }}
    </div>

    <!-- Top Products -->
    <div v-else-if="component === 'TopProducts'" class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>{{ t('Product') }}</th>
                    <th class="text-end">{{ t('Sold') }}</th>
                    <th class="text-end">{{ t('Revenue') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item, idx) in data.items" :key="item.product_id || idx">
                    <td>
                        <div class="fw-semibold text-truncate" style="max-width: 190px">{{ item.name }}</div>
                        <small v-if="item.sku" class="text-muted">{{ item.sku }}</small>
                    </td>
                    <td class="text-end">{{ item.total_qty }}</td>
                    <td class="text-end fw-semibold">{{ formatMoney(item.total_revenue) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Top Vendors -->
    <div v-else-if="component === 'TopVendors'" class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>{{ t('Vendor') }}</th>
                    <th class="text-end">{{ t('Orders') }}</th>
                    <th class="text-end">{{ t('Sales') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="vendor in data.items" :key="vendor.id">
                    <td class="fw-semibold">{{ vendor.name }}</td>
                    <td class="text-end">{{ vendor.orders_count }}</td>
                    <td class="text-end fw-semibold">{{ formatMoney(vendor.total_sales) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Latest Orders -->
    <div v-else-if="component === 'LatestOrders'" class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>{{ t('Order') }}</th>
                    <th>{{ t('Customer') }}</th>
                    <th>{{ t('Status') }}</th>
                    <th class="text-end">{{ t('Total') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="order in data.items" :key="order.id">
                    <td>
                        <Link
                            :href="safeRoute(panel === 'vendor' ? 'vendor.orders.show' : 'admin.orders.show', order.id)"
                            class="fw-semibold"
                        >
                            #{{ order.number }}
                        </Link>
                    </td>
                    <td>{{ order.customer_name }}</td>
                    <td>
                        <span v-if="order.status" class="badge bg-light text-dark border">
                            {{ order.status.name }}
                        </span>
                    </td>
                    <td class="text-end fw-semibold">{{ formatMoney(order.grand_total) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Latest Reviews -->
    <div v-else-if="component === 'LatestReviews'" class="list-group list-group-flush">
        <div v-for="review in data.items" :key="review.id" class="list-group-item px-0 d-flex justify-content-between align-items-center">
            <div class="text-truncate me-2">
                <div class="fw-semibold text-truncate">{{ review.product_name }}</div>
                <small class="text-muted">{{ review.user_name }} &bull; {{ review.rating }}/5</small>
            </div>
            <span class="badge bg-secondary-subtle text-secondary">{{ review.status }}</span>
        </div>
    </div>

    <!-- Low Stock -->
    <div v-else-if="component === 'LowStock'" class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>{{ t('Product') }}</th>
                    <th class="text-end">{{ t('Stock') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in data.items" :key="item.id">
                    <td>
                        <Link
                            :href="safeRoute(panel === 'vendor' ? 'vendor.products.edit' : 'admin.products.edit', item.code || item.id)"
                            class="fw-semibold text-truncate d-block"
                            style="max-width: 220px"
                        >
                            {{ item.name }}
                        </Link>
                        <small v-if="item.sku" class="text-muted">{{ item.sku }}</small>
                    </td>
                    <td class="text-end">
                        <span class="badge bg-danger-subtle text-danger">{{ item.stock_qty }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
