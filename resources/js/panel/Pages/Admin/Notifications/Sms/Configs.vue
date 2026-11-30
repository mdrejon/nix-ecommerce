<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

useLegacyStyles(['themes/panel/dist/css/sms-gateway-config.min.css']);

const props = defineProps({
    default_driver: { type: String, default: 'log' },
    drivers: { type: Array, default: () => [] },
});

const { t } = useTrans();

const driverCreds = {};
for (const d of props.drivers || []) {
    driverCreds[d.key] = { ...(d.credentials || {}) };
}

const activeTab = ref(props.default_driver || props.drivers?.[0]?.key || 'log');
const form = useForm({
    default_driver: props.default_driver || 'log',
    drivers: driverCreds,
});

const testModal = ref(false);
const testForm = useForm({ to: '', message: 'NIX eCommerce test SMS.' });

function submit() {
    form.put(route('admin.sms.configs.update'), { preserveScroll: true });
}

function sendTest() {
    testForm.post(route('admin.sms.test'), {
        preserveScroll: true,
        onSuccess: () => {
            testModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('SMS Gateway Config')" />

    <div>
        <PageHeader :title="t('SMS Gateway Config')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('SMS Configs') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-outline-primary" @click="testModal = true">{{ t('Send Test SMS') }}</button>
            </template>
        </PageHeader>

        <form @submit.prevent="submit">
            <Card class="mb-3">
                <div class="col-md-4 p-0">
                    <SelectInput
                        v-model="form.default_driver"
                        :label="t('Active Default SMS Driver')"
                        :options="drivers.map((d) => ({ value: d.key, label: d.name }))"
                    />
                </div>
            </Card>

            <Card>
                <ul class="nav nav-tabs mb-3">
                    <li v-for="d in drivers" :key="d.key" class="nav-item">
                        <button type="button" class="nav-link" :class="{ active: activeTab === d.key }" @click="activeTab = d.key">
                            {{ d.name }}
                        </button>
                    </li>
                </ul>

                <div v-for="d in drivers" v-show="activeTab === d.key" :key="`pane-${d.key}`">
                    <p v-if="!(d.fields || []).length" class="small text-muted">{{ t('No credentials needed for this driver.') }}</p>
                    <div class="row g-2">
                        <div v-for="f in d.fields || []" :key="f.key" class="col-md-6">
                            <TextInput
                                v-model="form.drivers[d.key][f.key]"
                                :type="f.type || 'text'"
                                :label="f.label || f.key"
                            />
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </Card>
        </form>

        <Modal v-model:show="testModal" :title="t('Send Test SMS')">
            <form @submit.prevent="sendTest">
                <TextInput v-model="testForm.to" :label="t('Phone Number')" placeholder="+8801..." :error="testForm.errors.to" required />
                <TextInput v-model="testForm.message" :label="t('Message')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="testModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="testForm.processing">{{ t('Send') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
