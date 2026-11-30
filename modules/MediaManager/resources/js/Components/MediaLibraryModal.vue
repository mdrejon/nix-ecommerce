<script setup>
import { computed, ref, watch } from 'vue';
import Modal from '@panel/Components/UI/Modal.vue';
import { http } from '@shared/utils/http';
import { formatFileSize } from '@shared/utils/format';
import { useToast } from '@shared/composables/useToast';
import { useTrans } from '@shared/composables/useTrans';
import FileDropzone from './FileDropzone.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    panel: { type: String, default: 'admin' },
    multiple: { type: Boolean, default: false },
    type: { type: String, default: 'image' }, // 'all' | 'image'
    selected: { type: Array, default: () => [] }, // [{ id, url, ... }] or [id]
});

const emit = defineEmits(['update:show', 'select']);

const { t } = useTrans();
const toast = useToast();

const activeTab = ref('library');
const search = ref('');
const items = ref([]);
const nextPage = ref(null);
const loading = ref(false);
const uploading = ref(false);
const picked = ref([]);

const mediaIndexRoute = computed(() => `${props.panel}.ajax.media.index`);
const mediaStoreRoute = computed(() => `${props.panel}.ajax.media.store`);

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            picked.value = Array.isArray(props.selected) ? [...props.selected] : [];
            fetchMedia(1, false);
        }
    }
);

async function fetchMedia(pageNum = 1, append = false) {
    if (!route().has(mediaIndexRoute.value)) {
        return;
    }
    loading.value = true;
    try {
        const res = await http.get(route(mediaIndexRoute.value), {
            params: {
                page: pageNum,
                search: search.value || undefined,
                type: props.type !== 'all' ? props.type : undefined,
            },
        });
        const list = res.data?.data ?? [];
        items.value = append ? [...items.value, ...list] : list;
        const meta = res.data?.meta;
        nextPage.value = meta && meta.current_page < meta.last_page ? meta.current_page + 1 : null;
    } catch {
        toast.error(t('Failed to load media library.'));
    } finally {
        loading.value = false;
    }
}

async function handleUpload(files) {
    if (!route().has(mediaStoreRoute.value) || files.length === 0) {
        return;
    }
    uploading.value = true;
    try {
        const formData = new FormData();
        for (const file of files) {
            formData.append('files[]', file);
        }
        const res = await http.post(route(mediaStoreRoute.value), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        const created = res.data?.data ?? [];
        items.value = [...created, ...items.value];
        if (created.length > 0) {
            if (props.multiple) {
                for (const m of created) {
                    if (!picked.value.some((p) => Number(p.id ?? p) === Number(m.id))) {
                        picked.value.push(m);
                    }
                }
            } else {
                picked.value = [created[0]];
            }
        }
        activeTab.value = 'library';
        toast.success(t('Files uploaded.'));
    } catch {
        toast.error(t('File upload failed.'));
    } finally {
        uploading.value = false;
    }
}

function isPicked(item) {
    return picked.value.some((p) => Number(p.id ?? p) === Number(item.id));
}

function toggleItem(item) {
    if (!props.multiple) {
        picked.value = [item];
        return;
    }
    const idx = picked.value.findIndex((p) => Number(p.id ?? p) === Number(item.id));
    if (idx >= 0) {
        picked.value.splice(idx, 1);
    } else {
        picked.value.push(item);
    }
}

function confirmSelection() {
    emit('select', props.multiple ? picked.value : (picked.value[0] ?? null));
    emit('update:show', false);
}
</script>

<template>
    <Modal :show="show" :title="t('Media Library')" size="xl" @update:show="emit('update:show', $event)">
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <button
                    type="button"
                    class="nav-link"
                    :class="{ active: activeTab === 'library' }"
                    @click="activeTab = 'library'"
                >
                    {{ t('Select File') }}
                </button>
            </li>
            <li class="nav-item">
                <button
                    type="button"
                    class="nav-link"
                    :class="{ active: activeTab === 'upload' }"
                    @click="activeTab = 'upload'"
                >
                    {{ t('Upload New') }}
                </button>
            </li>
        </ul>

        <div v-if="activeTab === 'upload'" class="py-2">
            <FileDropzone :disabled="uploading" @files="handleUpload" />
            <div v-if="uploading" class="text-center mt-3 text-muted small">
                <span class="spinner-border spinner-border-sm me-2" /> {{ t('Uploading...') }}
            </div>
        </div>

        <div v-else>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <input
                    v-model="search"
                    type="search"
                    class="form-control inputFieldDesign"
                    style="max-width: 300px;"
                    :placeholder="t('Search your files')"
                    @keyup.enter="fetchMedia(1, false)"
                >
                <button type="button" class="btn btn-light border" @click="fetchMedia(1, false)">
                    <i class="feather icon-search" />
                </button>
            </div>

            <div
                id="image-card-container"
                class="row g-3"
                style="max-height: 420px; overflow-y: auto;"
            >
                <div
                    v-for="item in items"
                    :key="item.id"
                    class="col-6 col-sm-4 col-md-3 col-lg-2"
                >
                    <div
                        class="border rounded p-2 h-100 cursor-pointer position-relative"
                        :class="isPicked(item) ? 'border-warning border-2 bg-warning bg-opacity-10' : 'border-light-subtle'"
                        @click="toggleItem(item)"
                    >
                        <div class="d-flex justify-content-center align-items-center bg-light rounded mb-2" style="height: 92px; overflow: hidden;">
                            <img
                                v-if="item.mime?.startsWith('image/') || item.thumb_url || item.url"
                                :src="item.thumb_url || item.url"
                                :alt="item.alt || item.name"
                                style="max-height: 100%; max-width: 100%; object-fit: contain;"
                            >
                            <i v-else class="feather icon-file fs-2 text-muted" />
                        </div>
                        <p class="small fw-semibold mb-0 text-truncate" :title="item.name">{{ item.name }}</p>
                        <small class="text-muted">{{ formatFileSize(item.size) }}</small>
                        <span
                            v-if="isPicked(item)"
                            class="position-absolute top-0 end-0 m-1 badge bg-warning text-dark"
                        >
                            <i class="feather icon-check" />
                        </span>
                    </div>
                </div>
                <div v-if="!loading && items.length === 0" class="col-12 text-center py-5 text-muted">
                    {{ t('No media files found.') }}
                </div>
            </div>

            <div v-if="nextPage" class="text-center mt-3">
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    :disabled="loading"
                    @click="fetchMedia(nextPage, true)"
                >
                    {{ loading ? t('Loading...') : t('Load More') }}
                </button>
            </div>
        </div>

        <template #footer>
            <button type="button" class="btn btn-light" @click="emit('update:show', false)">
                {{ t('Cancel') }}
            </button>
            <button
                type="button"
                class="btn btn-primary"
                :disabled="picked.length === 0"
                @click="confirmSelection"
            >
                {{ t('Use Selected') }} ({{ picked.length }})
            </button>
        </template>
    </Modal>
</template>
