<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    plan: { type: Object, default: null },
});

const emit = defineEmits(['update:show']);
const { t } = useTrans();

const DEFAULT_DURATIONS = { monthly: 30, yearly: 365, lifetime: 0 };

const intervalOptions = computed(() => [
    { value: 'monthly', label: t('Monthly') },
    { value: 'yearly', label: t('Yearly') },
    { value: 'lifetime', label: t('Lifetime') },
    { value: 'custom', label: t('Custom (days)') },
]);

const form = useForm({
    name: '',
    slug: '',
    price: 0,
    interval: 'monthly',
    duration_days: 30,
    product_limit: '',
    commission_rate: '',
    features: [],
    is_active: true,
    sort_order: 0,
});

watch(
    () => props.show,
    (open) => {
        if (!open) {
            return;
        }
        form.clearErrors();
        const p = props.plan;
        form.name = p?.name ?? '';
        form.slug = p?.slug ?? '';
        form.price = p?.price ?? 0;
        form.interval = p?.interval ?? 'monthly';
        form.duration_days = p?.duration_days ?? 30;
        form.product_limit = p?.product_limit ?? '';
        form.commission_rate = p?.commission_rate ?? '';
        form.features = [...(p?.features ?? [])];
        form.is_active = p ? Boolean(p.is_active) : true;
        form.sort_order = p?.sort_order ?? 0;
    },
);

watch(
    () => form.interval,
    (interval) => {
        if (interval in DEFAULT_DURATIONS) {
            form.duration_days = DEFAULT_DURATIONS[interval];
        }
    },
);

function close() {
    emit('update:show', false);
}

function blankToNull(value) {
    return value === '' || value === null || value === undefined ? null : Number(value);
}

function submit() {
    const transformed = form.transform((data) => ({
        ...data,
        slug: data.slug?.trim() || null,
        price: Number(data.price || 0),
        duration_days: Number(data.duration_days || 0),
        product_limit: blankToNull(data.product_limit),
        commission_rate: blankToNull(data.commission_rate),
        features: (data.features || []).map((f) => String(f).trim()).filter(Boolean),
        sort_order: Number(data.sort_order || 0),
    }));

    const options = { preserveScroll: true, onSuccess: close };

    if (props.plan?.id) {
        transformed.put(route('admin.subscriptions.plans.update', props.plan.id), options);
    } else {
        transformed.post(route('admin.subscriptions.plans.store'), options);
    }
}
</script>

<template>
    <Modal :show="show" size="lg" :title="plan ? t('Edit Plan') : t('New Plan')" @close="close">
        <form @submit.prevent="submit">
            <div class="row">
                <div class="col-md-6">
                    <TextInput v-model="form.name" :label="t('Plan Name')" :error="form.errors.name" required />
                </div>
                <div class="col-md-6">
                    <TextInput v-model="form.slug" :label="t('Slug')" :help="t('Leave empty to generate from the name.')" :error="form.errors.slug" />
                </div>
                <div class="col-md-4">
                    <TextInput v-model="form.price" type="number" step="0.01" min="0" :label="t('Price')" :error="form.errors.price" required />
                </div>
                <div class="col-md-4">
                    <SelectInput
                        v-model="form.interval"
                        :label="t('Billing Interval')"
                        :options="intervalOptions"
                        :clearable="false"
                        :error="form.errors.interval"
                        required
                    />
                </div>
                <div class="col-md-4">
                    <TextInput
                        v-model="form.duration_days"
                        type="number"
                        step="1"
                        min="0"
                        :label="t('Duration (days)')"
                        :help="t('0 = never expires')"
                        :error="form.errors.duration_days"
                        required
                    />
                </div>
                <div class="col-md-4">
                    <TextInput
                        v-model="form.product_limit"
                        type="number"
                        step="1"
                        min="0"
                        :label="t('Product Limit')"
                        :help="t('Empty = unlimited')"
                        :error="form.errors.product_limit"
                    />
                </div>
                <div class="col-md-4">
                    <TextInput
                        v-model="form.commission_rate"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        :label="t('Commission Rate (%)')"
                        :help="t('Empty = vendor default')"
                        :error="form.errors.commission_rate"
                    />
                </div>
                <div class="col-md-4">
                    <TextInput v-model="form.sort_order" type="number" step="1" min="0" :label="t('Sort Order')" :error="form.errors.sort_order" />
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">{{ t('Features') }}</label>
                <div v-for="(feature, idx) in form.features" :key="idx" class="input-group input-group-sm mb-2">
                    <input v-model="form.features[idx]" type="text" class="form-control" maxlength="255" :aria-label="t('Feature')" />
                    <button type="button" class="btn btn-outline-danger" :aria-label="t('Remove')" @click="form.features.splice(idx, 1)">
                        <i class="feather icon-x" />
                    </button>
                </div>
                <div v-if="form.errors.features" class="text-danger small">{{ form.errors.features }}</div>
                <button type="button" class="btn btn-sm btn-light" @click="form.features.push('')">
                    <i class="feather icon-plus me-1" />{{ t('Add Feature') }}
                </button>
            </div>

            <Switch v-model="form.is_active" :label="t('Active (visible to vendors)')" />

            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-light" @click="close">{{ t('Cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save Plan') }}</button>
            </div>
        </form>
    </Modal>
</template>
