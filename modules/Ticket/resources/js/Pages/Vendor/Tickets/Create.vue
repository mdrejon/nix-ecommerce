<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    departments: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    subject: '',
    department_id: props.departments?.[0]?.id || '',
    ticket_priority_id: props.priorities?.[0]?.id || '',
    message: '',
    attachments: [],
});

function submit() {
    form.post(route('vendor.tickets.store'), { forceFormData: true });
}
</script>

<template>
    <Head :title="t('New Support Ticket')" />

    <div>
        <PageHeader
            :title="t('Create Support Ticket')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('vendor.dashboard') },
                { label: t('Tickets'), url: route('vendor.tickets.index') },
                { label: t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-8">
                <Card :title="t('Ticket Details')">
                    <TextInput v-model="form.subject" :label="t('Subject')" :error="form.errors.subject" required />
                    <div class="row g-2">
                        <div class="col-md-6">
                            <SelectInput
                                v-model="form.department_id"
                                :label="t('Department')"
                                :options="departments.map((d) => ({ value: d.id, label: d.name }))"
                            />
                        </div>
                        <div class="col-md-6">
                            <SelectInput
                                v-model="form.ticket_priority_id"
                                :label="t('Priority')"
                                :options="priorities.map((p) => ({ value: p.id, label: p.name }))"
                            />
                        </div>
                    </div>
                    <TextArea v-model="form.message" :label="t('Message')" :rows="5" :error="form.errors.message" required />
                    <div class="mt-2">
                        <label class="form-label small fw-medium">{{ t('Attachments (optional)') }}</label>
                        <input
                            type="file"
                            multiple
                            class="form-control form-control-sm"
                            @change="(e) => (form.attachments = Array.from(e.target.files || []))"
                        />
                    </div>
                    <div class="mt-3">
                        <FormActions :processing="form.processing" :submit-label="t('Submit Ticket')" :cancel-url="route('vendor.tickets.index')" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
