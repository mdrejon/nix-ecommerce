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
    statuses: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    staff: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    user_id: '',
    subject: '',
    department_id: props.departments?.[0]?.id || '',
    ticket_status_id: props.statuses?.[0]?.id || '',
    ticket_priority_id: props.priorities?.[0]?.id || '',
    assigned_to: '',
    message: '',
});

function submit() {
    form.post(route('admin.tickets.store'));
}
</script>

<template>
    <Head :title="t('Create Support Ticket')" />

    <div>
        <PageHeader
            :title="t('Create Ticket')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Tickets'), url: route('admin.tickets.index') },
                { label: t('Create') },
            ]"
        />

        <form @submit.prevent="submit" class="row">
            <div class="col-lg-8">
                <Card :title="t('Ticket Details')">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <TextInput v-model="form.user_id" type="number" :label="t('User ID')" :error="form.errors.user_id" required />
                        </div>
                        <div class="col-md-8">
                            <TextInput v-model="form.subject" :label="t('Subject')" :error="form.errors.subject" required />
                        </div>
                        <div class="col-md-4">
                            <SelectInput
                                v-model="form.department_id"
                                :label="t('Department')"
                                :options="departments.map((d) => ({ value: d.id, label: d.name }))"
                            />
                        </div>
                        <div class="col-md-4">
                            <SelectInput
                                v-model="form.ticket_priority_id"
                                :label="t('Priority')"
                                :options="priorities.map((p) => ({ value: p.id, label: p.name }))"
                            />
                        </div>
                        <div class="col-md-4">
                            <SelectInput
                                v-model="form.assigned_to"
                                :label="t('Assign To')"
                                :options="staff.map((s) => ({ value: s.id, label: s.name }))"
                                :placeholder="t('Unassigned')"
                            />
                        </div>
                    </div>
                    <TextArea v-model="form.message" :label="t('Initial Message')" :rows="4" :error="form.errors.message" required />
                    <div class="mt-3">
                        <FormActions :processing="form.processing" :cancel-url="route('admin.tickets.index')" />
                    </div>
                </Card>
            </div>
        </form>
    </div>
</template>
