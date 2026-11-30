<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    items: { type: [Object, Array], default: () => [] },
});

const { t } = useTrans();

const list = computed(() => (Array.isArray(props.items) ? props.items : props.items?.data || []));
</script>

<template>
    <Head :title="t('Decorate Shop')" />

    <div>
        <PageHeader :title="t('Shop Home Layouts')" :breadcrumbs="[{ label: t('Dashboard'), url: route('vendor.dashboard') }, { label: t('Decorate Shop') }]">
            <template #actions>
                <Link :href="route('vendor.homes.create')" class="btn btn-sm btn-primary">+ {{ t('Create Layout') }}</Link>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Title') }}</th>
                            <th>{{ t('Slug') }}</th>
                            <th>{{ t('Default') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="h in list" :key="h.id">
                            <td class="fw-semibold">{{ h.title }}</td>
                            <td><code>{{ h.slug }}</code></td>
                            <td>
                                <span v-if="h.is_default_home" class="badge bg-primary">{{ t('Default Shop Home') }}</span>
                                <span v-else class="text-muted small">-</span>
                            </td>
                            <td>
                                <StatusBadge
                                    :value="h.is_active ? 'active' : 'inactive'"
                                    :label="h.is_active ? t('Active') : t('Inactive')"
                                    :color="h.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <Link :href="route('vendor.homes.builder.show', h.slug)" class="btn btn-xs btn-primary me-1">
                                    {{ t('Open Builder') }}
                                </Link>
                                <Link :href="route('vendor.homes.edit', h.id)" class="btn btn-xs btn-outline-secondary">
                                    {{ t('Settings') }}
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!list.length">
                            <td colspan="5" class="text-center text-muted py-4">
                                {{ t('No shop layouts created yet. Create one to customize your storefront page.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</template>
