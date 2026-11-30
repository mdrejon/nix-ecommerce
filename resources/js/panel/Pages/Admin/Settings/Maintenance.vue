<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    group: { type: String, default: 'maintenance' },
    settings: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const ipInput = ref('');

const form = useForm({
    enabled: toBool(props.settings?.enabled, false),
    message: props.settings?.message || 'We are currently performing scheduled maintenance. Please check back shortly.',
    secret: props.settings?.secret || '',
    allowed_ips: Array.isArray(props.settings?.allowed_ips) ? [...props.settings.allowed_ips] : [],
});

function addIp() {
    const val = ipInput.value.trim();
    if (val && !form.allowed_ips.includes(val)) {
        form.allowed_ips.push(val);
    }
    ipInput.value = '';
}

function submit() {
    form.put(route('admin.settings.update', 'maintenance'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Maintenance Mode')" />

    <SettingsShell :title="t('Maintenance Mode')" active-group="maintenance">
        <form @submit.prevent="submit">
            <Card :title="t('Maintenance Controls')">
                <Switch v-model="form.enabled" :label="t('Enable Maintenance Mode')" />
                <TextInput
                    v-model="form.secret"
                    type="password"
                    :label="t('Bypass Secret Token (keeps existing when ********)')"
                    :error="form.errors.secret"
                />
                <TextArea v-model="form.message" :label="t('Maintenance Notice Message')" :rows="3" :error="form.errors.message" />

                <div class="mb-3">
                    <label class="form-label small fw-medium">{{ t('Allowed Bypass IPs') }}</label>
                    <div class="input-group input-group-sm mb-2">
                        <input v-model="ipInput" type="text" class="form-control" placeholder="127.0.0.1" />
                        <button type="button" class="btn btn-outline-primary" @click="addIp">{{ t('Add IP') }}</button>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <span v-for="(ip, idx) in form.allowed_ips" :key="ip" class="badge bg-secondary-subtle text-dark">
                            {{ ip }}
                            <button type="button" class="btn-close btn-close-sm ms-1" style="font-size: 9px" @click="form.allowed_ips.splice(idx, 1)" />
                        </span>
                    </div>
                </div>

                <FormActions :processing="form.processing" />
            </Card>
        </form>
    </SettingsShell>
</template>
