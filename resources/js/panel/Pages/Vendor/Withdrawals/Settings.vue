<script setup>
import { computed, reactive, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

useLegacyStyles(['themes/panel/dist/css/withdrawal.min.css']);

const props = defineProps({
    methods: { type: [Array, Object], default: () => [] },
    types: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const methodList = computed(() => (Array.isArray(props.methods) ? props.methods : props.methods?.data || []));

const details = reactive({
    bank_name: '',
    account_name: '',
    account_number: '',
    branch_name: '',
    routing_number: '',
    email: '',
    phone: '',
    account_type: 'personal',
    label: '',
    account_info: '',
});

const form = useForm({
    type: props.types?.[0]?.value || 'bank',
    details: {},
    is_default: methodList.value.length === 0,
});

watch(
    () => form.type,
    () => {
        Object.keys(details).forEach((k) => {
            details[k] = k === 'account_type' ? 'personal' : '';
        });
    },
);

function buildDetailsPayload() {
    if (form.type === 'bank') {
        return {
            bank_name: details.bank_name,
            account_name: details.account_name,
            account_number: details.account_number,
            branch_name: details.branch_name,
            routing_number: details.routing_number,
        };
    }
    if (form.type === 'paypal') {
        return { email: details.email };
    }
    if (['bkash', 'nagad', 'rocket'].includes(form.type)) {
        return { phone: details.phone, account_type: details.account_type };
    }
    return { label: details.label, account_info: details.account_info };
}

function submit() {
    form.details = buildDetailsPayload();
    form.post(route('vendor.withdrawal.methods.store'), {
        preserveScroll: true,
        onSuccess: () => {
            Object.keys(details).forEach((k) => {
                details[k] = k === 'account_type' ? 'personal' : '';
            });
            form.is_default = false;
        },
    });
}

async function deleteMethod(method) {
    const ok = await confirm({
        title: t('Delete Payout Method'),
        text: t('Remove this :type payout method?', { type: method.type_label || method.type }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('vendor.withdrawal.methods.destroy', method.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Withdrawal Settings')" />

    <div>
        <PageHeader
            :title="t('Payout Methods')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Withdrawals'), url: route('vendor.withdrawals.index') },
                { label: t('Payout Methods') },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-7">
                <Card :title="t('Saved Payout Methods')">
                    <div v-if="methodList.length" class="d-flex flex-column gap-2">
                        <div v-for="m in methodList" :key="m.id" class="border rounded p-3 d-flex justify-content-between align-items-start">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-semibold">{{ m.type_label || m.type }}</span>
                                    <span v-if="m.is_default" class="badge bg-success-subtle text-success">{{ t('Default') }}</span>
                                </div>
                                <div class="small text-muted">
                                    <span v-for="(val, key) in m.details || {}" :key="key" class="me-3">
                                        <span class="text-capitalize">{{ String(key).replace(/_/g, ' ') }}:</span> <strong>{{ val }}</strong>
                                    </span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteMethod(m)">
                                <i class="feather icon-trash-2" />
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-muted small mb-0">{{ t('No payout methods added yet.') }}</p>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Add Payout Method')">
                    <form @submit.prevent="submit">
                        <SelectInput v-model="form.type" :label="t('Method Type')" :options="types" :error="form.errors.type" required />

                        <template v-if="form.type === 'bank'">
                            <TextInput v-model="details.bank_name" :label="t('Bank Name')" required />
                            <TextInput v-model="details.account_name" :label="t('Account Holder Name')" required />
                            <TextInput v-model="details.account_number" :label="t('Account Number')" required />
                            <TextInput v-model="details.branch_name" :label="t('Branch Name')" />
                            <TextInput v-model="details.routing_number" :label="t('Routing / SWIFT Code')" />
                        </template>

                        <template v-else-if="form.type === 'paypal'">
                            <TextInput v-model="details.email" type="email" :label="t('PayPal Email')" required />
                        </template>

                        <template v-else-if="['bkash', 'nagad', 'rocket'].includes(form.type)">
                            <TextInput v-model="details.phone" :label="t('Mobile Number')" required />
                            <SelectInput
                                v-model="details.account_type"
                                :label="t('Account Type')"
                                :options="[
                                    { value: 'personal', label: t('Personal') },
                                    { value: 'agent', label: t('Agent') },
                                    { value: 'merchant', label: t('Merchant') },
                                ]"
                            />
                        </template>

                        <template v-else>
                            <TextInput v-model="details.label" :label="t('Method Label')" required />
                            <TextInput v-model="details.account_info" :label="t('Account Details')" required />
                        </template>

                        <Checkbox v-model="form.is_default" :label="t('Set as default payout method')" />

                        <button type="submit" class="btn btn-primary btn-sm mt-3" :disabled="form.processing">
                            {{ t('Save Method') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
