<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { formatDate } from '@shared/utils/format';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import { subscriptionStatusMeta, intervalLabel } from '@modules/Subscription/resources/js/subscriptionStatus';

const props = defineProps({
    plans: { type: Array, default: () => [] },
    current_subscription: { type: Object, default: null },
    is_accessible: { type: Boolean, default: false },
    grace_period_days: { type: Number, default: 0 },
    product_count: { type: Number, default: 0 },
    gateways: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const current = computed(() => props.current_subscription);
const currentPlan = computed(() => current.value?.plan || null);
const statusMeta = computed(() => subscriptionStatusMeta(current.value?.status, t));
const productLimit = computed(() => currentPlan.value?.product_limit ?? null);
const usagePercent = computed(() =>
    productLimit.value ? Math.min(100, Math.round((props.product_count / Math.max(1, productLimit.value)) * 100)) : 0,
);

const selectedPlan = ref(null);
const form = useForm({ plan_id: null, payment_method: '' });

function isCurrent(plan) {
    return current.value?.plan_id === plan.id && ['active', 'grace_period'].includes(current.value?.status);
}

function choosePlan(plan) {
    selectedPlan.value = plan;
    form.clearErrors();
    form.plan_id = plan.id;
    form.payment_method = plan.price > 0 ? props.gateways[0]?.code || '' : '';
}

function subscribe() {
    form
        .transform((data) => ({ plan_id: data.plan_id, payment_method: data.payment_method || null }))
        .post(route('vendor.subscription.subscribe'), {
            preserveScroll: true,
            onSuccess: () => {
                selectedPlan.value = null;
            },
        });
}
</script>

<template>
    <Head :title="t('My Plan')" />

    <div>
        <PageHeader :title="t('My Subscription Plan')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('My Plan') }]" />

        <div v-if="!is_accessible" class="alert alert-warning d-flex align-items-center gap-2">
            <i class="feather icon-alert-triangle" />
            <span>{{ t('You do not have an active subscription. Choose a plan below to keep selling.') }}</span>
        </div>

        <Card v-if="current" :title="t('Current Plan')" class="mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="small text-muted">{{ t('Plan') }}</div>
                    <div class="fs-5 fw-bold">{{ currentPlan?.name || '-' }}</div>
                    <StatusBadge :value="current.status" :label="statusMeta.label" :color="statusMeta.color" />
                </div>
                <div class="col-6 col-md-2">
                    <div class="small text-muted">{{ t('Started') }}</div>
                    <div class="fw-semibold">{{ formatDate(current.starts_at) || '-' }}</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="small text-muted">{{ t('Expires') }}</div>
                    <div class="fw-semibold">{{ current.ends_at ? formatDate(current.ends_at) : t('Never') }}</div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">{{ t('Products used') }}</span>
                        <span class="fw-semibold">{{ product_count }} / {{ productLimit ?? '∞' }}</span>
                    </div>
                    <div class="progress" style="height: 8px">
                        <div
                            class="progress-bar"
                            :class="usagePercent >= 90 ? 'bg-danger' : 'bg-primary'"
                            role="progressbar"
                            :style="{ width: `${productLimit ? usagePercent : 0}%` }"
                            :aria-valuenow="usagePercent"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        />
                    </div>
                </div>
            </div>
            <p v-if="current.status === 'grace_period'" class="small text-warning mt-3 mb-0">
                {{ t('Your plan has expired. You are in a :days-day grace period — renew to avoid interruption.', { days: grace_period_days }) }}
            </p>
        </Card>

        <h6 class="fw-bold mb-3">{{ t('Available Plans') }}</h6>
        <div class="row g-3">
            <div v-for="plan in plans" :key="plan.id" class="col-md-6 col-xl-4">
                <div class="card h-100 mb-0" :class="isCurrent(plan) ? 'border border-2 border-primary' : ''">
                    <div class="card-body d-flex flex-column text-center">
                        <h5 class="mb-1">{{ plan.name }}</h5>
                        <div class="fs-2 fw-bold text-primary my-2">
                            {{ plan.price > 0 ? formatMoney(plan.price) : t('Free') }}
                        </div>
                        <div class="small text-muted mb-3">/ {{ intervalLabel(plan.interval, t) }}</div>
                        <ul class="list-unstyled small text-start mx-auto mb-4 flex-grow-1">
                            <li class="mb-1"><i class="feather icon-check text-success me-1" />{{ plan.product_limit !== null ? t('Up to :count products', { count: plan.product_limit }) : t('Unlimited products') }}</li>
                            <li class="mb-1"><i class="feather icon-check text-success me-1" />{{ plan.duration_days > 0 ? t(':days days access', { days: plan.duration_days }) : t('Lifetime access') }}</li>
                            <li v-if="plan.commission_rate !== null" class="mb-1"><i class="feather icon-check text-success me-1" />{{ t(':rate% commission', { rate: plan.commission_rate }) }}</li>
                            <li v-for="(feature, idx) in plan.features" :key="idx" class="mb-1"><i class="feather icon-check text-success me-1" />{{ feature }}</li>
                        </ul>
                        <button
                            type="button"
                            class="btn w-100"
                            :class="isCurrent(plan) ? 'btn-outline-primary' : 'btn-primary'"
                            @click="choosePlan(plan)"
                        >
                            {{ isCurrent(plan) ? t('Renew Plan') : t('Choose Plan') }}
                        </button>
                    </div>
                </div>
            </div>
            <div v-if="!plans.length" class="col-12">
                <Card><p class="text-center text-muted mb-0 py-3">{{ t('No subscription plans are available right now.') }}</p></Card>
            </div>
        </div>

        <Modal :show="Boolean(selectedPlan)" :title="t('Subscribe to :plan', { plan: selectedPlan?.name || '' })" @close="selectedPlan = null">
            <form v-if="selectedPlan" @submit.prevent="subscribe">
                <p class="mb-3">
                    {{ t('Amount') }}: <strong>{{ selectedPlan.price > 0 ? formatMoney(selectedPlan.price) : t('Free') }}</strong>
                </p>

                <div v-if="selectedPlan.price > 0">
                    <label class="form-label fw-semibold">{{ t('Payment Method') }}</label>
                    <div v-if="!gateways.length" class="alert alert-danger small mb-0">{{ t('No payment gateway is available. Please contact the marketplace admin.') }}</div>
                    <div v-for="gw in gateways" :key="gw.code" class="form-check border rounded p-2 ps-5 mb-2">
                        <input :id="`gw-${gw.code}`" v-model="form.payment_method" class="form-check-input" type="radio" :value="gw.code" />
                        <label class="form-check-label d-flex align-items-center gap-2" :for="`gw-${gw.code}`">
                            <img v-if="gw.logo_url" :src="gw.logo_url" :alt="gw.name" style="height: 20px" />
                            <span class="fw-semibold">{{ gw.name }}</span>
                            <span v-if="gw.is_sandbox" class="badge bg-warning-subtle text-warning">{{ t('Sandbox') }}</span>
                        </label>
                        <div v-if="gw.instructions && form.payment_method === gw.code" class="small text-muted mt-1">{{ gw.instructions }}</div>
                    </div>
                    <div v-if="form.errors.payment_method" class="text-danger small">{{ form.errors.payment_method }}</div>
                </div>
                <div v-if="form.errors.plan_id" class="text-danger small">{{ form.errors.plan_id }}</div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="selectedPlan = null">{{ t('Cancel') }}</button>
                    <button
                        type="submit"
                        class="btn btn-sm btn-primary"
                        :disabled="form.processing || (selectedPlan.price > 0 && !form.payment_method)"
                    >
                        {{ selectedPlan.price > 0 ? t('Pay & Subscribe') : t('Activate Plan') }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
