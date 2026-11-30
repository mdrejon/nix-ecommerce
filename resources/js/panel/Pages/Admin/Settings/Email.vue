<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    group: { type: String, default: 'email' },
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();

const form = useForm({
    protocol: props.settings?.protocol || 'smtp',
    smtp_host: props.settings?.smtp_host || '',
    smtp_port: props.settings?.smtp_port ?? 587,
    smtp_username: props.settings?.smtp_username || '',
    smtp_password: props.settings?.smtp_password || '',
    encryption: props.settings?.encryption || 'tls',
    from_address: props.settings?.from_address || 'noreply@example.com',
    from_name: props.settings?.from_name || 'NIX eCommerce',
});

const testModal = ref(false);
const testForm = useForm({
    to: '',
    subject: 'Test Email',
    message: 'This is a test email from NIX eCommerce.',
});

function submit() {
    form.put(route('admin.settings.update', 'email'), { preserveScroll: true });
}

function sendTest() {
    testForm.post(route('admin.settings.email.test'), {
        preserveScroll: true,
        onSuccess: () => {
            testModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('Email / SMTP Settings')" />

    <SettingsShell :title="t('Email / SMTP Settings')" active-group="email">
        <form @submit.prevent="submit">
            <Card :title="t('Outgoing Mail Configuration')">
                <template #header-actions>
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="testModal = true">{{ t('Send Test Email') }}</button>
                </template>

                <div class="row g-2">
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.protocol"
                            :label="t('Protocol')"
                            :options="[
                                { value: 'smtp', label: 'SMTP' },
                                { value: 'sendmail', label: 'Sendmail' },
                                { value: 'log', label: 'Log Driver' },
                                { value: 'ses', label: 'Amazon SES' },
                                { value: 'mailgun', label: 'Mailgun' },
                            ]"
                        />
                    </div>
                    <div class="col-md-5">
                        <TextInput v-model="form.smtp_host" :label="t('SMTP Host')" :error="form.errors.smtp_host" />
                    </div>
                    <div class="col-md-3">
                        <TextInput v-model="form.smtp_port" type="number" :label="t('SMTP Port')" :error="form.errors.smtp_port" />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.encryption"
                            :label="t('Encryption')"
                            :options="[
                                { value: 'tls', label: 'TLS' },
                                { value: 'ssl', label: 'SSL' },
                                { value: 'none', label: 'None' },
                            ]"
                        />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.smtp_username" :label="t('SMTP Username')" />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.smtp_password" type="password" :label="t('SMTP Password')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.from_name" :label="t('From Name')" :error="form.errors.from_name" required />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.from_address" type="email" :label="t('From Email')" :error="form.errors.from_address" required />
                    </div>
                </div>

                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </Card>
        </form>

        <Modal v-model:show="testModal" :title="t('Send Test Email')">
            <form @submit.prevent="sendTest">
                <TextInput v-model="testForm.to" type="email" :label="t('Recipient Email')" :error="testForm.errors.to" required />
                <TextInput v-model="testForm.subject" :label="t('Subject')" />
                <TextArea v-model="testForm.message" :label="t('Message')" :rows="3" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="testModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="testForm.processing">{{ t('Send') }}</button>
                </div>
            </form>
        </Modal>
    </SettingsShell>
</template>
