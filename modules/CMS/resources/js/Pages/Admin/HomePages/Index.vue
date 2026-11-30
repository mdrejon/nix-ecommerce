<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    items: { type: [Object, Array], default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const list = computed(() => (Array.isArray(props.items) ? props.items : props.items?.data || []));

function setDefault(row) {
    router.post(route('admin.cms.homes.default', row.id), {}, { preserveScroll: true });
}

async function destroyHome(row) {
    const ok = await confirm({
        title: t('Delete Home Layout'),
        text: t('Delete :title?', { title: row.title }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.cms.homes.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Home Pages')" />

    <div>
        <PageHeader :title="t('Home Page Layouts')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Home Pages') }]">
            <template #actions>
                <Link :href="route('admin.cms.homes.create')" class="btn btn-sm btn-primary">+ {{ t('Create Home Layout') }}</Link>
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
                                <span v-if="h.is_default_home" class="badge bg-primary">{{ t('Default Home') }}</span>
                                <button v-else type="button" class="btn btn-xs btn-outline-primary" @click="setDefault(h)">
                                    {{ t('Set as Default') }}
                                </button>
                            </td>
                            <td>
                                <StatusBadge
                                    :value="h.is_active ? 'active' : 'inactive'"
                                    :label="h.is_active ? t('Active') : t('Inactive')"
                                    :color="h.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <Link :href="route('admin.cms.builder.show', h.slug)" class="btn btn-xs btn-primary me-1">
                                    {{ t('Open Builder') }}
                                </Link>
                                <Link :href="route('admin.cms.homes.edit', h.id)" class="btn btn-xs btn-outline-secondary me-1">
                                    {{ t('Settings') }}
                                </Link>
                                <button v-if="!h.is_default_home" type="button" class="btn btn-xs btn-outline-danger" @click="destroyHome(h)">
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</template>
