<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Modal from '@panel/Components/UI/Modal.vue';
import Dropdown from '@panel/Components/UI/Dropdown.vue';
import Pagination from '@shared/components/Pagination.vue';
import EmptyState from '@shared/components/EmptyState.vue';
import { useQueryFilters } from '@shared/composables/useQueryFilters';
import { useConfirm } from '@shared/composables/useConfirm';
import { useToast } from '@shared/composables/useToast';
import { useTrans } from '@shared/composables/useTrans';
import { formatFileSize } from '@shared/utils/format';

const props = defineProps({
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', type: 'all' }) },
    stats: { type: Object, default: () => ({ total: 0, size: 0 }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();
const toast = useToast();
const { filters } = useQueryFilters({
    search: props.filters?.search ?? '',
    type: props.filters?.type ?? 'all',
}, 'admin.media.index');

const infoItem = ref(null);
const showInfoModal = ref(false);

function openInfo(item) {
    infoItem.value = item;
    showInfoModal.value = true;
}

async function copyUrl(url) {
    try {
        await navigator.clipboard.writeText(url);
        toast.success(t('Link copied to clipboard.'));
    } catch {
        toast.info(url);
    }
}

async function deleteMedia(item) {
    const ok = await confirm({
        title: t('Delete media file?'),
        text: item.name,
        danger: true,
    });
    if (!ok) {
        return;
    }

    router.delete(route('admin.media.destroy', item.id), { preserveScroll: true });
}
</script>

<template>
    <div id="media-manager-container" class="col-sm-12">
        <Head :title="t('Media Manager')" />

        <div class="card">
            <div class="card-header d-md-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 h6">{{ t('All files') }}</h5>
                    <small class="text-muted">
                        {{ t(':count files', { count: stats.total ?? 0 }) }} · {{ formatFileSize(stats.size ?? 0) }}
                    </small>
                </div>
                <Link :href="route('admin.media.create')" class="btn m-0 btn-outline-primary custom-btn-small add-files-btn">
                    <span class="fa fa-plus me-1" /> {{ t('Add Files') }}
                </Link>
            </div>

            <div class="px-4 pt-3">
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-3">
                        <select v-model="filters.type" class="form-select inputFieldDesign">
                            <option value="all">{{ t('All Types') }}</option>
                            <option value="image">{{ t('Images') }}</option>
                            <option value="document">{{ t('PDF Documents') }}</option>
                            <option value="archive">{{ t('Archives (ZIP)') }}</option>
                        </select>
                    </div>
                    <div class="col-md-5 ms-auto">
                        <input
                            v-model="filters.search"
                            type="search"
                            class="form-control inputFieldDesign"
                            :placeholder="t('Search your files')"
                        >
                    </div>
                </div>
            </div>

            <div class="card-block px-4 pb-4">
                <div v-if="(items.data ?? []).length === 0">
                    <EmptyState :title="t('No media files found')" />
                </div>
                <div v-else class="card-arrangement-design">
                    <div v-for="item in items.data" :key="item.id" class="card-design">
                        <div class="thumbnail card-border-design position-relative">
                            <div class="card-dropdown">
                                <Dropdown>
                                    <template #trigger>
                                        <span class="dropdown-icon cursor-pointer">
                                            <i class="fa fa-ellipsis-v" />
                                        </span>
                                    </template>
                                    <button type="button" class="dropdown-item" @click="openInfo(item)">
                                        <i class="fa fa-info-circle me-2" /> {{ t('Details Info') }}
                                    </button>
                                    <a v-if="item.url" :href="item.url" target="_blank" rel="noopener" class="dropdown-item">
                                        <i class="fa fa-download me-2" /> {{ t('Download') }}
                                    </a>
                                    <button v-if="item.url" type="button" class="dropdown-item" @click="copyUrl(item.url)">
                                        <i class="fa fa-copy me-2" /> {{ t('Copy Link') }}
                                    </button>
                                    <button type="button" class="dropdown-item text-danger" @click="deleteMedia(item)">
                                        <i class="fa fa-trash me-2" /> {{ t('Delete') }}
                                    </button>
                                </Dropdown>
                            </div>

                            <div class="d-flex justify-content-center align-items-center bg-light rounded mb-2" style="height: 120px; overflow: hidden;">
                                <img
                                    v-if="item.mime?.startsWith('image/') || item.thumb_url"
                                    :src="item.thumb_url || item.url"
                                    :alt="item.alt || item.name"
                                    style="max-height: 100%; max-width: 100%; object-fit: contain;"
                                >
                                <i v-else class="feather icon-file fs-1 text-muted" />
                            </div>
                            <p class="small fw-semibold mb-0 text-truncate" :title="item.name">{{ item.name }}</p>
                            <small class="text-muted">{{ formatFileSize(item.size) }}</small>
                        </div>
                    </div>
                </div>

                <div class="mt-3 d-flex justify-content-end">
                    <Pagination :meta="items.meta" :links="items.links" variant="bootstrap" />
                </div>
            </div>
        </div>

        <Modal v-model:show="showInfoModal" :title="t('File Info')">
            <div v-if="infoItem" class="d-flex flex-column gap-2">
                <div>
                    <label class="form-label small mb-1">{{ t('File Name') }}</label>
                    <input type="text" class="form-control inputFieldDesign" readonly :value="infoItem.name">
                </div>
                <div>
                    <label class="form-label small mb-1">{{ t('File Type') }}</label>
                    <input type="text" class="form-control inputFieldDesign" readonly :value="infoItem.mime">
                </div>
                <div>
                    <label class="form-label small mb-1">{{ t('File Size') }}</label>
                    <input type="text" class="form-control inputFieldDesign" readonly :value="formatFileSize(infoItem.size)">
                </div>
                <div v-if="infoItem.url">
                    <label class="form-label small mb-1">{{ t('URL') }}</label>
                    <input type="text" class="form-control inputFieldDesign" readonly :value="infoItem.url">
                </div>
            </div>
        </Modal>
    </div>
</template>
