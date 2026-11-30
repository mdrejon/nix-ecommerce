<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    transaction: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const form = useForm({
    status: props.transaction.status || 'completed',
    description: props.transaction.description || '',
});

function submit() {
    form.put(route('admin.transactions.update', props.transaction.id));
}
</script>

<template>
    <Head :title="`${t('Edit Transaction')} ${transaction.number}`" />

    <div>
        <PageHeader
            :title="`${t('Edit Transaction')} ${transaction.number}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Transactions'), url: route('admin.transactions.index') },
                { label: transaction.number },
            ]"
        />

        <div class="row">
            <div class="col-lg-6">
                <Card :title="t('Adjustment Details')">
                    <div class="mb-3 small text-muted">
                        {{ t('Vendor') }}: <strong>{{ transaction.vendor?.name || '-' }}</strong> ·
                        {{ t('Amount') }}: <strong>{{ formatMoney(transaction.amount) }}</strong> ({{ transaction.direction }})
                    </div>
                    <form @submit.prevent="submit">
                        <SelectInput v-model="form.status" :label="t('Status')" :options="statuses" :error="form.errors.status" />
                        <TextInput v-model="form.description" :label="t('Description')" :error="form.errors.description" required />
                        <div class="mt-3">
                            <FormActions :processing="form.processing" :cancel-url="route('admin.transactions.index')" />
                        </div>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
