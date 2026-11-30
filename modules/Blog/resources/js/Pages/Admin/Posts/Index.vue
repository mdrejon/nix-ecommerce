<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import DataTable from '@panel/Components/Table/DataTable.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import RowActions from '@panel/Components/Table/RowActions.vue';

const props = defineProps({
    posts: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const { filters: queryFilters, reset } = useQueryFilters(
    {
        search: props.filters?.search || '',
        status: props.filters?.status || '',
        category_id: props.filters?.category_id || '',
        per_page: 20,
    },
    'admin.blogs.index',
);

const columns = [
    { key: 'title', label: t('Article') },
    { key: 'category', label: t('Category') },
    { key: 'author', label: t('Author') },
    { key: 'status', label: t('Status') },
    { key: 'published_at', label: t('Published') },
];

async function destroyPost(row) {
    const ok = await confirm({ title: t('Delete Post'), text: row.title, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.blogs.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Blog Posts')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Blog Posts')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Blog Posts') }]">
            <template #actions>
                <Link :href="route('admin.blog-categories.index')" class="btn btn-sm btn-outline-secondary me-2">
                    {{ t('Categories') }}
                </Link>
                <Link :href="route('admin.blogs.create')" class="btn btn-sm btn-primary">+ {{ t('New Post') }}</Link>
            </template>
        </PageHeader>

        <DataTable
            :items="posts"
            :columns="columns"
            v-model:filters="queryFilters"
            :filter-definitions="[
                { key: 'status', label: t('Status'), options: statuses },
                { key: 'category_id', label: t('Category'), options: categories.map((c) => ({ value: c.id, label: c.name })) },
            ]"
            @reset="reset"
        >
            <template #cell-title="{ row }">
                <div class="d-flex align-items-center gap-2">
                    <img
                        v-if="row.thumb_url || row.image_url"
                        :src="row.thumb_url || row.image_url"
                        :alt="row.title"
                        style="width: 40px; height: 28px; object-fit: cover"
                        class="rounded border"
                    />
                    <div>
                        <div class="fw-semibold">{{ row.title }}</div>
                        <div class="small text-muted">/{{ row.slug }}</div>
                    </div>
                </div>
            </template>

            <template #cell-category="{ row }">{{ row.category?.name || '-' }}</template>
            <template #cell-author="{ row }">{{ row.author?.name || '-' }}</template>
            <template #cell-status="{ row }">
                <StatusBadge
                    :value="row.status"
                    :label="row.status_label || row.status"
                    :color="row.status === 'published' ? 'success' : 'secondary'"
                />
            </template>
            <template #cell-published_at="{ row }">
                {{ row.published_at ? new Date(row.published_at).toLocaleDateString() : '-' }}
            </template>

            <template #actions="{ row }">
                <RowActions :edit-url="route('admin.blogs.edit', row.id)" @delete="destroyPost(row)" />
            </template>
        </DataTable>
    </div>
</template>
