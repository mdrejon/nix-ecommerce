<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import Pagination from '@shared/components/Pagination.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    assignments: { type: Object, required: true },
    summary: { type: Object, default: () => ({ total_cod_collected: 0, total_commission: 0 }) },
    options: { type: Object, default: () => ({ statuses: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const activeAssignment = ref(null);
const statusForm = useForm({
    status: 'delivered',
    collected_amount: 0,
    note: '',
});

function openUpdate(row) {
    activeAssignment.value = row;
    statusForm.status = row.status?.value || row.status || 'picked_up';
    statusForm.collected_amount = row.collected_amount || row.cod_amount || 0;
    statusForm.note = row.note || '';
}

function submitStatus() {
    statusForm.put(route('delivery.assignments.status', activeAssignment.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            activeAssignment.value = null;
        },
    });
}

function filterStatus(status) {
    router.get(route('delivery.index'), status ? { status } : {}, { preserveState: true, replace: true });
}
</script>

<template>
    <Head :title="t('My Deliveries')" />

    <div>
        <PageHeader :title="t('Delivery Portal')" :breadcrumbs="[{ label: t('Deliveries') }]">
            <template #actions>
                <Link :href="route('delivery.withdrawals.index')" class="btn btn-sm btn-primary">
                    <i class="feather icon-credit-card me-1" />{{ t('Earnings & Withdrawals') }}
                </Link>
            </template>
        </PageHeader>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-4">
                <div class="card mb-0 border-start border-4 border-primary">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('COD Collected') }}</div>
                        <div class="fs-5 fw-bold">{{ formatMoney(summary.total_cod_collected || 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card mb-0 border-start border-4 border-success">
                    <div class="card-body py-3">
                        <div class="small text-muted">{{ t('Commission Earned') }}</div>
                        <div class="fs-5 fw-bold text-success">{{ formatMoney(summary.total_commission || 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-1 mb-3">
            <button type="button" class="btn btn-xs btn-outline-secondary" @click="filterStatus('')">{{ t('All') }}</button>
            <button
                v-for="st in options.statuses || []"
                :key="st.value"
                type="button"
                class="btn btn-xs btn-outline-primary"
                @click="filterStatus(st.value)"
            >
                {{ st.label }}
            </button>
        </div>

        <div class="row g-3">
            <div v-for="row in assignments.data || []" :key="row.id" class="col-md-6 col-xl-4">
                <Card>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold">{{ row.sub_order?.number || `#${row.sub_order_id}` }}</div>
                            <div class="small text-muted">{{ t('Order') }}: {{ row.sub_order?.order_number || '-' }}</div>
                        </div>
                        <StatusBadge
                            :value="row.status?.value || row.status"
                            :label="row.status?.label"
                            :color="row.status?.color || 'secondary'"
                        />
                    </div>

                    <div class="small mb-2">
                        <div><strong>{{ t('Customer') }}:</strong> {{ row.sub_order?.customer_name || '-' }}</div>
                        <div v-if="row.sub_order?.customer_phone">
                            <strong>{{ t('Phone') }}:</strong>
                            <a :href="`tel:${row.sub_order.customer_phone}`">{{ row.sub_order.customer_phone }}</a>
                        </div>
                        <div><strong>{{ t('COD Due') }}:</strong> {{ formatMoney(row.cod_amount || 0) }}</div>
                        <div><strong>{{ t('Collected') }}:</strong> {{ formatMoney(row.collected_amount || 0) }}</div>
                        <div><strong>{{ t('Commission') }}:</strong> <span class="text-success">{{ formatMoney(row.commission || 0) }}</span></div>
                    </div>

                    <button type="button" class="btn btn-sm btn-primary w-100" @click="openUpdate(row)">
                        {{ t('Update Status') }}
                    </button>
                </Card>
            </div>
            <div v-if="!(assignments.data || []).length" class="col-12">
                <Card><p class="text-center text-muted mb-0 py-3">{{ t('No delivery assignments found.') }}</p></Card>
            </div>
        </div>

        <div v-if="(assignments.meta?.links || []).length > 3" class="mt-3">
            <Pagination :links="assignments.meta.links" variant="bootstrap" />
        </div>

        <Modal :show="Boolean(activeAssignment)" :title="`${t('Update Delivery')} ${activeAssignment?.sub_order?.number || ''}`" @close="activeAssignment = null">
            <form @submit.prevent="submitStatus">
                <SelectInput v-model="statusForm.status" :label="t('Delivery Status')" :options="options.statuses || []" required />
                <TextInput
                    v-model.number="statusForm.collected_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    :label="t('COD Collected Amount')"
                    :error="statusForm.errors.collected_amount"
                />
                <TextArea v-model="statusForm.note" :label="t('Note')" :rows="2" />
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="statusForm.processing">{{ t('Save Update') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
