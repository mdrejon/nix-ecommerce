<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

const props = defineProps({
    zones: { type: Array, default: () => [] },
    methods: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ method_types: [], cost_types: [], free_requirements: [] }) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();
const { confirm } = useConfirm();

const form = useForm({
    zone_id: props.zones?.[0]?.id || '',
    type: props.options?.method_types?.[0]?.value || 'flat_rate',
    name: '',
    cost: 0,
    cost_type: props.options?.cost_types?.[0]?.value || 'fixed',
    is_taxable: false,
    free_requirement: '',
    min_amount: '',
    is_active: true,
    sort_order: 0,
});

function submit() {
    form.post(route('vendor.shipping.methods.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.name = '';
            form.cost = 0;
        },
    });
}

async function destroyMethod(m) {
    const ok = await confirm({
        title: t('Delete Shipping Method'),
        text: m.name,
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('vendor.shipping.methods.destroy', m.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Store Shipping Methods')" />

    <div>
        <PageHeader :title="t('Shipping Methods')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Shipping') }]" />

        <div class="row g-3">
            <div class="col-lg-7">
                <Card :title="t('Active Vendor Methods')">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Name') }}</th>
                                    <th>{{ t('Zone') }}</th>
                                    <th>{{ t('Type') }}</th>
                                    <th>{{ t('Cost') }}</th>
                                    <th>{{ t('Status') }}</th>
                                    <th class="text-end">{{ t('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="m in methods" :key="m.id">
                                    <td class="fw-semibold">{{ m.name }}</td>
                                    <td>{{ m.zone?.name || '-' }}</td>
                                    <td>{{ m.type }}</td>
                                    <td>{{ formatMoney(m.cost || 0) }}</td>
                                    <td>
                                        <StatusBadge :value="m.is_active ? 'active' : 'inactive'" :label="m.is_active ? t('Active') : t('Inactive')" />
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="destroyMethod(m)">
                                            {{ t('Delete') }}
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!methods.length">
                                    <td colspan="6" class="text-center text-muted py-4">{{ t('No store shipping methods added yet.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Add Shipping Method')">
                    <form @submit.prevent="submit">
                        <SelectInput
                            v-model="form.zone_id"
                            :label="t('Shipping Zone')"
                            :options="zones.map((z) => ({ value: z.id, label: z.name }))"
                            :error="form.errors.zone_id"
                            required
                        />
                        <SelectInput
                            v-model="form.type"
                            :label="t('Method Type')"
                            :options="options.method_types || []"
                            :error="form.errors.type"
                            required
                        />
                        <TextInput v-model="form.name" :label="t('Method Name')" :error="form.errors.name" required />
                        <div class="row g-2">
                            <div class="col-6">
                                <TextInput v-model="form.cost" type="number" step="0.01" min="0" :label="t('Cost')" :error="form.errors.cost" />
                            </div>
                            <div class="col-6">
                                <SelectInput
                                    v-model="form.cost_type"
                                    :label="t('Cost Type')"
                                    :options="options.cost_types || []"
                                    :error="form.errors.cost_type"
                                />
                            </div>
                        </div>
                        <SelectInput
                            v-if="form.type === 'free_shipping'"
                            v-model="form.free_requirement"
                            :label="t('Free Shipping Requirement')"
                            :options="options.free_requirements || []"
                            :placeholder="t('None')"
                        />
                        <TextInput
                            v-if="form.type === 'free_shipping'"
                            v-model="form.min_amount"
                            type="number"
                            step="0.01"
                            min="0"
                            :label="t('Minimum Order Amount')"
                        />
                        <Checkbox v-model="form.is_taxable" :label="t('Taxable shipping')" />
                        <Checkbox v-model="form.is_active" :label="t('Active')" />

                        <button type="submit" class="btn btn-primary btn-sm mt-3" :disabled="form.processing">
                            {{ t('Save Method') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
