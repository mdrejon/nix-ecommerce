<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import FileDropzone from '@modules/MediaManager/resources/js/Components/FileDropzone.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import { formatFileSize } from '@shared/utils/format';
import { useTrans } from '@shared/composables/useTrans';

const { t } = useTrans();

const form = useForm({
    files: [],
});

function handleFiles(selected) {
    form.files = [...form.files, ...selected];
}

function removeFile(idx) {
    form.files.splice(idx, 1);
}

function submit() {
    form.post(route('admin.media.store'), {
        forceFormData: true,
    });
}
</script>

<template>
    <div class="col-sm-12">
        <Head :title="t('Upload Files')" />
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ t('Upload New Files') }}</h5>
                <Link :href="route('admin.media.index')" class="btn btn-sm btn-outline-secondary">
                    <i class="feather icon-arrow-left me-1" /> {{ t('Back to Files') }}
                </Link>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <FileDropzone @files="handleFiles" />

                    <div v-if="form.errors.files || form.errors['files.0']" class="invalid-feedback d-block mt-2">
                        {{ form.errors.files || form.errors['files.0'] }}
                    </div>

                    <ul v-if="form.files.length > 0" class="list-group mt-3">
                        <li
                            v-for="(file, idx) in form.files"
                            :key="`${file.name}-${idx}`"
                            class="list-group-item d-flex align-items-center justify-content-between"
                        >
                            <div>
                                <strong class="small">{{ file.name }}</strong>
                                <span class="text-muted small ms-2">{{ formatFileSize(file.size) }}</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeFile(idx)">
                                <i class="feather icon-x" />
                            </button>
                        </li>
                    </ul>

                    <FormActions
                        :processing="form.processing"
                        :cancel-url="route('admin.media.index')"
                        :submit-label="t('Upload Files')"
                    />
                </form>
            </div>
        </div>
    </div>
</template>
