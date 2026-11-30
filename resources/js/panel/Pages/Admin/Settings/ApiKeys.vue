<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';

const props = defineProps({
    tokens: { type: Array, default: () => [] },
    newToken: { type: String, default: null },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const form = useForm({
    name: '',
});

function createToken() {
    form.post(route('admin.api-keys.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

async function revokeToken(tok) {
    const ok = await confirm({
        title: t('Revoke API Key'),
        text: t('Revoke :name?', { name: tok.name }),
        confirmText: t('Revoke'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.api-keys.destroy', tok.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('API Keys')" />

    <SettingsShell :title="t('Sanctum API Keys')" active-group="api-keys">
        <div v-if="newToken" class="alert alert-success">
            <div class="fw-semibold">{{ t('Copy your new personal access token now (shown once):') }}</div>
            <code class="d-block mt-1 user-select-all">{{ newToken }}</code>
        </div>

        <Card :title="t('Generate New API Key')" class="mb-3">
            <form @submit.prevent="createToken" class="d-flex align-items-end gap-2">
                <div class="flex-grow-1">
                    <TextInput v-model="form.name" :label="t('Token Label')" placeholder="Mobile App Key" :error="form.errors.name" required />
                </div>
                <button type="submit" class="btn btn-primary btn-sm mb-3" :disabled="form.processing">{{ t('Generate') }}</button>
            </form>
        </Card>

        <Card :title="t('Active Tokens')">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Last Used') }}</th>
                            <th>{{ t('Created') }}</th>
                            <th class="text-end">{{ t('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="tok in tokens" :key="tok.id">
                            <td class="fw-semibold">{{ tok.name }}</td>
                            <td class="small text-muted">{{ tok.last_used_at ? new Date(tok.last_used_at).toLocaleString() : t('Never') }}</td>
                            <td class="small text-muted">{{ new Date(tok.created_at).toLocaleDateString() }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-danger" @click="revokeToken(tok)">{{ t('Revoke') }}</button>
                            </td>
                        </tr>
                        <tr v-if="!tokens.length">
                            <td colspan="4" class="text-center text-muted py-3">{{ t('No API tokens issued yet.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </SettingsShell>
</template>
