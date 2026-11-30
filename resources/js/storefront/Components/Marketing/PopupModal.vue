<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';

const page = usePage();
const { t } = useTrans();

const popup = computed(() => page.props.popup || null);
const visible = ref(false);
let timerId = null;

const newsletterForm = useForm({
    email: '',
});

function storageKey(id) {
    return `nix_popup_seen_${id}`;
}

function shouldShow(item) {
    if (!item || !item.id) {
        return false;
    }

    const freq = item.frequency || 'once';
    if (freq === 'every_visit' || freq === 'always') {
        return true;
    }

    try {
        const stored = localStorage.getItem(storageKey(item.id));
        if (!stored) {
            return true;
        }
        if (freq === 'once') {
            return false;
        }
        if (freq === 'daily') {
            const elapsed = Date.now() - Number(stored);
            return elapsed > 24 * 60 * 60 * 1000;
        }
    } catch {
        return true;
    }

    return true;
}

function markSeen(item) {
    if (!item?.id) {
        return;
    }
    try {
        localStorage.setItem(storageKey(item.id), String(Date.now()));
    } catch {
        // Ignore storage errors.
    }
}

function close() {
    if (popup.value) {
        markSeen(popup.value);
    }
    visible.value = false;
}

function submitSubscribe() {
    newsletterForm.post(route('subscribe'), {
        preserveScroll: true,
        onSuccess: () => {
            newsletterForm.reset();
            close();
        },
    });
}

watch(
    popup,
    (next) => {
        if (timerId) {
            clearTimeout(timerId);
            timerId = null;
        }
        visible.value = false;

        if (!shouldShow(next)) {
            return;
        }

        const delayMs = Math.max(0, Number(next.delay_seconds || 0)) * 1000;
        timerId = setTimeout(() => {
            visible.value = true;
        }, delayMs);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (timerId) {
        clearTimeout(timerId);
    }
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="visible && popup"
            class="tw-fixed tw-inset-0 tw-z-50 tw-flex tw-items-center tw-justify-center tw-p-4 tw-bg-black/60"
        >
            <div
                class="tw-relative tw-bg-white tw-rounded-lg tw-shadow-2xl tw-overflow-hidden tw-w-full tw-max-w-lg"
                :style="{
                    backgroundImage: popup.background_image_url ? `url(${popup.background_image_url})` : undefined,
                    backgroundSize: 'cover',
                    backgroundPosition: 'center',
                }"
            >
                <button
                    type="button"
                    class="tw-absolute tw-top-3 tw-end-3 tw-z-10 tw-w-8 tw-h-8 tw-rounded-full tw-bg-white/90 tw-text-gray-700 hover:tw-text-gray-950 tw-flex tw-items-center tw-justify-center tw-shadow"
                    :aria-label="t('Close')"
                    @click="close"
                >
                    <i class="fas fa-times" />
                </button>

                <div v-if="popup.image_url" class="tw-w-full tw-max-h-56 tw-overflow-hidden">
                    <img :src="popup.image_url" :alt="popup.title || popup.name" class="tw-w-full tw-h-full tw-object-cover" loading="lazy" decoding="async" />
                </div>

                <div class="tw-p-6 tw-text-center tw-space-y-3 tw-bg-white/95">
                    <img
                        v-if="popup.logo_url"
                        :src="popup.logo_url"
                        :alt="popup.title || ''"
                        class="tw-h-10 tw-mx-auto tw-object-contain"
                        loading="lazy"
                        decoding="async"
                    />

                    <h3 v-if="popup.title" class="tw-text-xl tw-font-bold tw-text-gray-900">
                        {{ popup.title }}
                    </h3>

                    <div
                        v-if="popup.content"
                        class="tw-text-sm tw-text-gray-600 tw-leading-relaxed"
                        v-html="popup.content"
                    />

                    <form
                        v-if="popup.type === 'subscribe'"
                        class="tw-flex tw-gap-2 tw-pt-2"
                        @submit.prevent="submitSubscribe"
                    >
                        <input
                            v-model="newsletterForm.email"
                            type="email"
                            required
                            :placeholder="t('Enter your email')"
                            class="tw-flex-1 tw-h-10 tw-px-3 tw-text-sm tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                        />
                        <button
                            type="submit"
                            :disabled="newsletterForm.processing"
                            class="tw-h-10 tw-px-4 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-xs tw-font-bold"
                        >
                            {{ popup.button_title || t('Subscribe') }}
                        </button>
                    </form>

                    <div v-else-if="popup.button_link" class="tw-pt-2">
                        <Link
                            :href="popup.button_link"
                            class="tw-inline-block tw-px-6 tw-py-2.5 tw-rounded primary-bg-color tw-bg-[#fcca19] tw-text-gray-900 tw-text-sm tw-font-semibold hover:tw-brightness-95"
                            @click="close"
                        >
                            {{ popup.button_title || t('Shop Now') }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
