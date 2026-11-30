<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { formatDate } from '@shared/utils/format';
import Pagination from '@shared/components/Pagination.vue';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import EmptyState from '@panel/Components/UI/EmptyState.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import PlanFormModal from '@modules/Subscription/resources/js/Components/PlanFormModal.vue';
import { subscriptionStatusMeta, intervalLabel } from '@modules/Subscription/resources/js/subscriptionStatus';

const props = defineProps({
    plans: { type: Array, default: () => [] },
    vendor_subscriptions: { type: Object, default: () => ({ data: [] }) },
    settings: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const showPlanModal = ref(false);
const editingPlan = ref(null);

const subscriptions = computed(() => props.vendor_subscriptions?.data || []);
const subscriptionLinks = computed(() => props.vendor_subscriptions?.meta?.links || props.vendor_subscriptions?.links || []);

function openNewPlan() {
    editingPlan.value = null;
    showPlanModal.value = true;
}

function openEditPlan(plan) {
    editingPlan.value = plan;
    showPlanModal.value = true;
}

async function deletePlan(plan) {
    const ok = await confirm({
        title: t('Delete Plan'),
        text: t('Delete plan ":name"? Existing vendor subscriptions are not affected.', { name: plan.name }),
        confirmText: t('Delete'),
    });
    if (ok) {
        router.delete(route('admin.subscriptions.plans.destroy', plan.id), { preserveScroll: true });
    }
}

const settingsForm = useForm({
    grace_period_days: props.settings?.grace_period_days ?? 7,
    require_subscription: Boolean(props.settings?.require_subscription),
});

function saveSettings() {
    settingsForm.put(route('admin.subscriptions.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Subscription Plans')" />

    <div>
        <PageHeader :title="t('Subscription Plans')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Subscriptions') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openNewPlan">
                    <i class="feather icon-plus me-1" />{{ t('New Plan') }}
                </button>
            </template>
        </PageHeader>

        <div class="row g-3 mb-3">
            <div v-for="plan in plans" :key="plan.id" class="col-md-6 col-xl-4">
                <div class="card h-100 mb-0" :class="{ 'opacity-75': !plan.is_active }">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="mb-0">{{ plan.name }}</h5>
                                <small class="text-muted font-monospace">{{ plan.slug }}</small>
                            </div>
                            <StatusBadge :value="plan.is_active ? 'active' : 'inactive'" :label="plan.is_active ? t('Active') : t('Inactive')" :color="plan.is_active ? 'success' : 'secondary'" />
                        </div>
                        <div class="fs-3 fw-bold text-primary">
                            {{ plan.price > 0 ? formatMoney(plan.price) : t('Free') }}
                            <small class="fs-6 text-muted fw-normal">/ {{ intervalLabel(plan.interval, t) }}</small>
                        </div>
                        <ul class="list-unstyled small my-3 flex-grow-1">
                            <li><i class="feather icon-clock me-1 text-muted" />{{ plan.duration_days > 0 ? t(':days days', { days: plan.duration_days }) : t('Never expires') }}</li>
                            <li><i class="feather icon-package me-1 text-muted" />{{ plan.product_limit !== null ? t('Up to :count products', { count: plan.product_limit }) : t('Unlimited products') }}</li>
                            <li v-if="plan.commission_rate !== null"><i class="feather icon-percent me-1 text-muted" />{{ t(':rate% commission', { rate: plan.commission_rate }) }}</li>
                            <li v-for="(feature, idx) in plan.features" :key="idx"><i class="feather icon-check me-1 text-success" />{{ feature }}</li>
                        </ul>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary flex-fill" @click="openEditPlan(plan)">
                                <i class="feather icon-edit me-1" />{{ t('Edit') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" :aria-label="t('Delete')" @click="deletePlan(plan)">
                                <i class="feather icon-trash-2" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div v-if="!plans.length" class="col-12">
                <Card>
                    <EmptyState icon="feather icon-layers" :title="t('No subscription plans yet')" :description="t('Create a plan so vendors can subscribe.')" />
                </Card>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-8">
                <Card :title="t('Vendor Subscriptions')" no-padding>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ t('Vendor') }}</th>
                                    <th>{{ t('Plan') }}</th>
                                    <th>{{ t('Start') }}</th>
                                    <th>{{ t('Expires') }}</th>
                                    <th>{{ t('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="sub in subscriptions" :key="sub.id">
                                    <td class="fw-semibold">{{ sub.vendor?.name || `#${sub.vendor_id}` }}</td>
                                    <td>{{ sub.plan?.name || '-' }}</td>
                                    <td>{{ formatDate(sub.starts_at) || '-' }}</td>
                                    <td>{{ sub.ends_at ? formatDate(sub.ends_at) : t('Never') }}</td>
                                    <td>
                                        <StatusBadge
                                            :value="sub.status"
                                            :label="subscriptionStatusMeta(sub.status, t).label"
                                            :color="subscriptionStatusMeta(sub.status, t).color"
                                        />
                                    </td>
                                </tr>
                                <tr v-if="!subscriptions.length">
                                    <td colspan="5" class="text-center text-muted py-4">{{ t('No vendor subscriptions yet.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="subscriptionLinks.length > 3" class="p-3 border-top">
                        <Pagination :links="subscriptionLinks" variant="bootstrap" />
                    </div>
                </Card>
            </div>

            <div class="col-xl-4">
                <Card :title="t('Subscription Settings')">
                    <form @submit.prevent="saveSettings">
                        <TextInput
                            v-model="settingsForm.grace_period_days"
                            type="number"
                            step="1"
                            min="0"
                            max="90"
                            :label="t('Grace Period (days)')"
                            :help="t('Days a vendor keeps access after the plan expires.')"
                            :error="settingsForm.errors.grace_period_days"
                            required
                        />
                        <Switch
                            v-model="settingsForm.require_subscription"
                            :label="t('Require an active subscription for all vendors')"
                            :error="settingsForm.errors.require_subscription"
                        />
                        <button type="submit" class="btn btn-sm btn-primary mt-2" :disabled="settingsForm.processing">
                            {{ t('Save Settings') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>

        <PlanFormModal v-model:show="showPlanModal" :plan="editingPlan" />
    </div>
</template>
