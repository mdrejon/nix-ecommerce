<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    languages: { type: [Object, Array], default: () => [] },
    directions: { type: Array, default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const list = computed(() => (Array.isArray(props.languages) ? props.languages : props.languages?.data || []));
const showModal = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    code: '',
    flag: '',
    direction: props.directions?.[0]?.value || 'ltr',
    is_default: false,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.direction = 'ltr';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(lang) {
    editing.value = lang;
    form.name = lang.name;
    form.code = lang.code;
    form.flag = lang.flag || '';
    form.direction = lang.direction || 'ltr';
    form.is_default = Boolean(lang.is_default);
    form.is_active = Boolean(lang.is_active);
    showModal.value = true;
}

function submit() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    };
    if (editing.value) {
        form.put(route('admin.languages.update', editing.value.id), opts);
    } else {
        form.post(route('admin.languages.store'), opts);
    }
}

async function destroyLang(lang) {
    if (lang.is_default) {
        return;
    }
    const ok = await confirm({
        title: t('Delete Language'),
        text: t('Delete :name?', { name: lang.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.languages.destroy', lang.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Languages')" />

    <SettingsShell :title="t('Languages')" active-group="languages">
        <Card :title="t('Manage Languages')">
            <template #header-actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Language') }}</button>
            </template>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Language') }}</th>
                            <th>{{ t('Code') }}</th>
                            <th>{{ t('Direction') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in list" :key="l.id">
                            <td>
                                <span v-if="l.flag" class="me-1">{{ l.flag }}</span>
                                <strong>{{ l.name }}</strong>
                                <span v-if="l.is_default" class="badge bg-primary ms-1">{{ t('Default') }}</span>
                            </td>
                            <td><code>{{ l.code }}</code></td>
                            <td class="text-uppercase small">{{ l.direction }}</td>
                            <td>
                                <StatusBadge
                                    :value="l.is_active ? 'active' : 'inactive'"
                                    :label="l.is_active ? t('Active') : t('Inactive')"
                                    :color="l.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <Link :href="route('admin.languages.translations.index', l.id)" class="btn btn-xs btn-outline-primary me-1">
                                    {{ t('Translations') }}
                                </Link>
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(l)">{{ t('Edit') }}</button>
                                <button v-if="!l.is_default" type="button" class="btn btn-xs btn-outline-danger" @click="destroyLang(l)">
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Language') : t('Add Language')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <div class="row g-2">
                    <div class="col-4">
                        <TextInput v-model="form.code" :label="t('Code')" placeholder="bn" :error="form.errors.code" required />
                    </div>
                    <div class="col-4">
                        <TextInput v-model="form.flag" :label="t('Flag Emoji')" placeholder="🇧🇩" />
                    </div>
                    <div class="col-4">
                        <SelectInput v-model="form.direction" :label="t('Direction')" :options="directions" />
                    </div>
                </div>
                <Switch v-model="form.is_default" :label="t('Set as Default Language')" />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </SettingsShell>
</template>
