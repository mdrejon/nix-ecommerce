<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useAsset } from '@shared/composables/useAsset';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { asset } = useAsset();
const { t } = useTrans();

const showPassword = ref(false);
const siteName = computed(() => page.props?.settings?.site_name ?? 'NIX eCommerce');
const logoUrl = computed(
    () => page.props?.settings?.logo_url || asset('themes/panel/assets/img/nix-logo-dark.svg')
);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('admin.login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="card borderless shadow-sm">
        <Head :title="t('Admin Login')" />
        <div class="card-body text-center">
            <div class="mb-4">
                <img
                    :src="logoUrl"
                    :alt="siteName"
                    style="max-height: 44px; object-fit: contain;"
                >
            </div>
            <h4 class="mb-1 f-w-600">{{ t('Sign In') }}</h4>
            <p class="text-muted small mb-4">{{ t('Access the :name admin workspace', { name: siteName }) }}</p>

            <form class="text-start" @submit.prevent="submit">
                <div class="form-group mb-3">
                    <label class="form-label" for="admin-login-email">{{ t('Email or Phone') }}</label>
                    <input
                        id="admin-login-email"
                        v-model="form.email"
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': form.errors.email }"
                        :placeholder="t('admin@example.com')"
                        autocomplete="username"
                        required
                        autofocus
                    >
                    <div v-if="form.errors.email" class="invalid-feedback d-block">
                        {{ form.errors.email }}
                    </div>
                </div>

                <div class="form-group mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0" for="admin-login-password">{{ t('Password') }}</label>
                        <Link
                            v-if="route().has('password.request')"
                            :href="route('password.request')"
                            class="small text-muted"
                        >
                            {{ t('Forgot password?') }}
                        </Link>
                    </div>
                    <div class="input-group">
                        <input
                            id="admin-login-password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            class="form-control"
                            :class="{ 'is-invalid': form.errors.password }"
                            :placeholder="t('Password')"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            :aria-label="showPassword ? t('Hide password') : t('Show password')"
                            @click="showPassword = !showPassword"
                        >
                            <i class="feather" :class="showPassword ? 'icon-eye-off' : 'icon-eye'" />
                        </button>
                    </div>
                    <div v-if="form.errors.password" class="invalid-feedback d-block">
                        {{ form.errors.password }}
                    </div>
                </div>

                <div v-if="form.errors.recaptcha_token" class="alert alert-danger py-2 small">
                    {{ form.errors.recaptcha_token }}
                </div>

                <div class="form-group d-flex align-items-center justify-content-between mb-4">
                    <div class="form-check">
                        <input
                            id="admin-remember"
                            v-model="form.remember"
                            type="checkbox"
                            class="form-check-input"
                        >
                        <label class="form-check-label" for="admin-remember">{{ t('Remember me') }}</label>
                    </div>
                    <Link :href="route('home')" class="small text-muted">
                        {{ t('Back to Storefront') }}
                    </Link>
                </div>

                <button
                    type="submit"
                    class="btn btn-primary w-100 shadow-2"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="spinner-border spinner-border-sm me-2" role="status" />
                    {{ form.processing ? t('Signing in...') : t('Sign In') }}
                </button>
            </form>
        </div>
    </div>
</template>
