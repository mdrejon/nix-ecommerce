<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    template: { type: Object, required: true },
    allowed_variables: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    name: props.template.name || '',
    subject: props.template.subject || '',
    body: props.template.body || '',
    is_active: Boolean(props.template.is_active ?? true),
});

const previewModal = ref(false);
const previewData = ref({ subject: '', body: '' });

function insertVar(v) {
    form.body += ` {{${v}}}`;
}

async function openPreview() {
    const { data } = await axios.post(route('admin.email-templates.preview', props.template.id), {
        subject: form.subject,
        body: form.body,
    });
    previewData.value = data || { subject: form.subject, body: form.body };
    previewModal.value = true;
}

function submit() {
    form.put(route('admin.email-templates.update', props.template.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Edit Email Template')}: ${template.name}`" />

    <div>
        <PageHeader
            :title="`${t('Edit Email Template')}: ${template.name}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Email Templates'), url: route('admin.email-templates.index') },
                { label: template.slug },
            ]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-outline-primary" @click="openPreview">{{ t('Live Preview') }}</button>
            </template>
        </PageHeader>

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('Template Content')">
                    <form @submit.prevent="submit">
                        <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                        <TextInput v-model="form.subject" :label="t('Subject Line')" :error="form.errors.subject" required />
                        <RichEditor v-model="form.body" :label="t('HTML Body')" :error="form.errors.body" />
                        <div class="mt-2">
                            <Switch v-model="form.is_active" :label="t('Enabled')" />
                        </div>
                        <div class="mt-3">
                            <FormActions :processing="form.processing" :cancel-url="route('admin.email-templates.index')" />
                        </div>
                    </form>
                </Card>
            </div>

            <div class="col-lg-4">
                <Card :title="t('Allowed Variables')">
                    <p class="small text-muted mb-2">{{ t('Click to append variable to body:') }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        <button
                            v-for="v in allowed_variables"
                            :key="v"
                            type="button"
                            class="btn btn-xs btn-outline-secondary"
                            @click="insertVar(v)"
                        >
                            {{ `\{\{${v}\}\}` }}
                        </button>
                    </div>
                </Card>
            </div>
        </div>

        <Modal v-model:show="previewModal" :title="t('Rendered Email Preview')" size="lg">
            <div class="fw-semibold border-bottom pb-2 mb-3">{{ previewData.subject }}</div>
            <div class="border rounded p-3 bg-light" v-html="previewData.body" />
        </Modal>
    </div>
</template>
