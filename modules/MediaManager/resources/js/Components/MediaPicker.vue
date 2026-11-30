<script setup>
import { computed, ref, watch } from 'vue';
import FormGroup from '@panel/Components/Form/FormGroup.vue';
import { useTrans } from '@shared/composables/useTrans';
import MediaLibraryModal from './MediaLibraryModal.vue';

const props = defineProps({
    modelValue: { type: [Number, String, Array, null], default: null },
    initialMedia: { type: [Object, Array, null], default: null },
    label: { type: String, default: '' },
    panel: { type: String, default: 'admin' },
    multiple: { type: Boolean, default: false },
    type: { type: String, default: 'image' },
    error: { type: String, default: '' },
    help: { type: String, default: '' },
    required: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'selected']);
const { t } = useTrans();

const showModal = ref(false);
const selectedMedia = ref([]);

watch(
    () => props.initialMedia,
    (val) => {
        if (!val) {
            selectedMedia.value = [];
            return;
        }
        selectedMedia.value = Array.isArray(val) ? [...val] : [val];
    },
    { immediate: true }
);

const preselectedForModal = computed(() => {
    if (selectedMedia.value.length > 0) {
        return selectedMedia.value;
    }
    if (props.multiple && Array.isArray(props.modelValue)) {
        return props.modelValue.map((id) => ({ id }));
    }
    if (!props.multiple && props.modelValue) {
        return [{ id: props.modelValue }];
    }
    return [];
});

function handleSelect(result) {
    if (props.multiple) {
        const list = Array.isArray(result) ? result : [];
        selectedMedia.value = list;
        emit('update:modelValue', list.map((m) => m.id));
        emit('selected', list);
    } else {
        selectedMedia.value = result ? [result] : [];
        emit('update:modelValue', result ? result.id : null);
        emit('selected', result);
    }
}

function removeMedia(idx) {
    if (props.multiple) {
        const next = [...selectedMedia.value];
        next.splice(idx, 1);
        selectedMedia.value = next;
        emit('update:modelValue', next.map((m) => m.id));
    } else {
        selectedMedia.value = [];
        emit('update:modelValue', null);
    }
}
</script>

<template>
    <FormGroup :label="label" :required="required" :error="error" :help="help">
        <div class="mv-form-dropzone mv-form-media-field">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <button
                    type="button"
                    class="btn btn-outline-primary btn-sm"
                    @click="showModal = true"
                >
                    <i class="fa fa-folder-open me-1" />
                    {{ multiple ? t('Choose Files') : t('Browse Media') }}
                </button>
                <span v-if="!multiple && modelValue && selectedMedia.length === 0" class="small text-muted">
                    ID #{{ modelValue }}
                </span>
            </div>

            <div v-if="selectedMedia.length > 0" class="d-flex flex-wrap gap-2 mt-2">
                <div
                    v-for="(item, idx) in selectedMedia"
                    :key="item.id || idx"
                    class="position-relative border rounded p-1 bg-white"
                    style="width: 84px; height: 84px;"
                >
                    <img
                        v-if="item.thumb_url || item.url"
                        :src="item.thumb_url || item.url"
                        :alt="item.alt || item.name || 'Media'"
                        class="w-100 h-100 rounded"
                        style="object-fit: cover;"
                    >
                    <div v-else class="w-100 h-100 d-flex align-items-center justify-content-center small text-muted">
                        #{{ item.id }}
                    </div>
                    <button
                        type="button"
                        class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 d-flex align-items-center justify-content-center"
                        style="width: 20px; height: 20px; transform: translate(30%, -30%); border-radius: 50%;"
                        :aria-label="t('Remove')"
                        @click="removeMedia(idx)"
                    >
                        ×
                    </button>
                </div>
            </div>
        </div>

        <MediaLibraryModal
            v-model:show="showModal"
            :panel="panel"
            :multiple="multiple"
            :type="type"
            :selected="preselectedForModal"
            @select="handleSelect"
        />
    </FormGroup>
</template>
