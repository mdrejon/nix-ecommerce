<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

const { t } = useTrans();
const form = useForm({ file: null });

function submit() {
    form.post(route('admin.users.import.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset('file'),
    });
}
</script>

<template>
    <Head :title="t('Import Users')" />

    <div>
        <PageHeader :title="t('Import Users CSV')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Import Users') }]">
            <template #actions>
                <a :href="route('admin.users.import.sample')" class="btn btn-sm btn-outline-secondary me-2">
                    <i class="feather icon-download me-1" />{{ t('Download Sample CSV') }}
                </a>
                <Link :href="route('admin.imports.index')" class="btn btn-sm btn-outline-primary">{{ t('View Queue') }}</Link>
            </template>
        </PageHeader>

        <div class="row">
            <div class="col-lg-6">
                <Card :title="t('Upload Users CSV')">
                    <form @submit.prevent="submit">
                        <p class="small text-muted">{{ t('Columns: name, email, phone, role.') }}</p>
                        <input
                            type="file"
                            accept=".csv,.txt"
                            class="form-control mb-2"
                            @change="(e) => (form.file = e.target.files?.[0] || null)"
                            required
                        />
                        <div v-if="form.errors.file" class="text-danger small mb-2">{{ form.errors.file }}</div>
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="form.processing">{{ t('Import Users') }}</button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
