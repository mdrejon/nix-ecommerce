<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    template: { type: Object, required: true },
    allowed_variables: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    name: props.template.name || '',
    body: props.template.body || '',
    is_active: Boolean(props.template.is_active ?? true),
});

function insertVar(v) {
    form.body += ` {{${v}}}`;
}

function submit() {
    form.put(route('admin.sms.templates.update', props.template.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('Edit SMS Template')}: ${template.name}`" />

    <div>
        <PageHeader
            :title="`${t('Edit SMS Template')}: ${template.name}`"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('SMS Templates'), url: route('admin.sms.templates.index') },
                { label: template.slug },
            ]"
        />

        <div class="row g-3">
            <div class="col-lg-8">
                <Card :title="t('SMS Content')">
                    <form @submit.prevent="submit">
                        <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                        <TextArea v-model="form.body" :label="t('SMS Body')" :rows="4" :error="form.errors.body" required />
                        <Switch v-model="form.is_active" :label="t('Enabled')" />
                        <div class="mt-3">
                            <FormActions :processing="form.processing" :cancel-url="route('admin.sms.templates.index')" />
                        </div>
                    </form>
                </Card>
            </div>
            <div class="col-lg-4">
                <Card :title="t('Available Variables')">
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
    </div>
</template>
