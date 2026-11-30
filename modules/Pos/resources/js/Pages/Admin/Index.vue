<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';

const props = defineProps({
    panel: { type: String, default: 'admin' },
    session: { type: Object, default: null },
    locations: { type: Array, default: () => [] },
    customers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const customerList = ref([...props.customers]);
const catalog = ref([...props.products]);
const searchQuery = ref('');
const barcodeQuery = ref('');
const loadingProducts = ref(false);
const variationModalProduct = ref(null);
const closeModal = ref(false);
const customerModal = ref(false);

const openForm = useForm({
    location_id: props.locations.find((l) => l.is_default)?.id || props.locations[0]?.id || '',
    opening_cash: 0,
    note: '',
});

const closeForm = useForm({
    closing_cash: props.session?.opening_cash ?? 0,
    note: '',
});

const newCustomerForm = ref({ name: '', email: '', phone: '' });
const customerError = ref('');

const cart = ref([]);
const checkoutForm = useForm({
    customer_id: '',
    customer_name: 'Walk-in Customer',
    customer_phone: '',
    payment_method: 'cash',
    discount: 0,
    note: '',
    idempotency_key: '',
    items: [],
});

const subtotal = computed(() => cart.value.reduce((sum, item) => sum + item.price * item.qty, 0));
const total = computed(() => Math.max(0, subtotal.value - (Number(checkoutForm.discount) || 0)));
const itemCount = computed(() => cart.value.reduce((sum, item) => sum + Number(item.qty || 0), 0));

const paymentModal = ref(false);
const tendered = ref(0);
const changeDue = computed(() => Math.max(0, (Number(tendered.value) || 0) - total.value));
const tenderShort = computed(() => checkoutForm.payment_method === 'cash' && (Number(tendered.value) || 0) < total.value);
const barcodeInput = ref(null);
const scanError = ref('');
const isFullscreen = ref(false);

function newIdempotencyKey() {
    return typeof crypto !== 'undefined' && crypto.randomUUID
        ? crypto.randomUUID()
        : `pos-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

function focusBarcode() {
    nextTick(() => barcodeInput.value?.focus());
}

function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.().catch(() => {});
    } else {
        document.exitFullscreen?.();
    }
}

function syncFullscreen() {
    isFullscreen.value = Boolean(document.fullscreenElement);
}

onMounted(() => {
    document.addEventListener('fullscreenchange', syncFullscreen);
    if (props.session) {
        focusBarcode();
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('fullscreenchange', syncFullscreen);
});

watch(
    () => checkoutForm.customer_id,
    (id) => {
        const customer = customerList.value.find((c) => c.id === id);
        checkoutForm.customer_name = customer?.name || 'Walk-in Customer';
        checkoutForm.customer_phone = customer?.phone || '';
    },
);

function openPayment() {
    if (!cart.value.length) {
        return;
    }
    tendered.value = Math.ceil(total.value);
    paymentModal.value = true;
}

function openSession() {
    openForm.post(route(`${props.panel}.pos.sessions.open`), { preserveScroll: true });
}

function submitCloseSession() {
    closeForm.post(route(`${props.panel}.pos.sessions.close`, props.session.id), {
        onSuccess: () => {
            closeModal.value = false;
        },
    });
}

async function fetchProducts(barcodeOnly = false) {
    if (barcodeOnly && !barcodeQuery.value.trim()) {
        return;
    }
    scanError.value = '';
    loadingProducts.value = true;
    try {
        const params = {
            location_id: props.session?.location_id,
            search: barcodeOnly ? '' : searchQuery.value,
            barcode: barcodeOnly ? barcodeQuery.value : '',
        };
        const { data } = await axios.get(route(`${props.panel}.pos.products`), { params });
        const list = data?.data || [];
        if (barcodeOnly && list.length === 1) {
            handleProductClick(list[0], barcodeQuery.value);
            barcodeQuery.value = '';
            focusBarcode();
        } else if (barcodeOnly && list.length === 0) {
            scanError.value = t('No product matches barcode :code', { code: barcodeQuery.value });
            barcodeQuery.value = '';
            focusBarcode();
        } else {
            catalog.value = list;
        }
    } finally {
        loadingProducts.value = false;
    }
}

function handleProductClick(product, matchedBarcode = '') {
    if (product.variations?.length) {
        if (matchedBarcode) {
            const matchedVar = product.variations.find((v) => v.barcode === matchedBarcode || v.sku === matchedBarcode);
            if (matchedVar) {
                addToCart(product, matchedVar);
                return;
            }
        }
        variationModalProduct.value = product;
        return;
    }
    addToCart(product, null);
}

function addToCart(product, variation) {
    const variationId = variation?.id || null;
    const key = `${product.id}-${variationId || 0}`;
    const existing = cart.value.find((i) => i.key === key);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.value.push({
            key,
            product_id: product.id,
            variation_id: variationId,
            name: variation ? `${product.name} (${variation.sku})` : product.name,
            sku: variation?.sku || product.sku,
            price: Number(variation ? variation.price : product.price),
            qty: 1,
        });
    }
    variationModalProduct.value = null;
    focusBarcode();
}

function removeFromCart(key) {
    cart.value = cart.value.filter((i) => i.key !== key);
}

async function createQuickCustomer() {
    customerError.value = '';
    try {
        const { data } = await axios.post(route(`${props.panel}.pos.customers.store`), newCustomerForm.value, {
            headers: { Accept: 'application/json' },
        });
        if (data?.customer) {
            customerList.value.unshift(data.customer);
            checkoutForm.customer_id = data.customer.id;
            checkoutForm.customer_name = data.customer.name;
            checkoutForm.customer_phone = data.customer.phone || '';
            newCustomerForm.value = { name: '', email: '', phone: '' };
            customerModal.value = false;
        }
    } catch (e) {
        customerError.value = e.response?.data?.message || t('Unable to create customer.');
    }
}

function submitCheckout() {
    if (!cart.value.length) {
        return;
    }
    checkoutForm.items = cart.value.map((i) => ({
        product_id: i.product_id,
        variation_id: i.variation_id,
        qty: Math.max(1, Number(i.qty) || 1),
    }));
    checkoutForm.idempotency_key ||= newIdempotencyKey();
    checkoutForm.post(route(`${props.panel}.pos.checkout`), {
        onSuccess: () => {
            cart.value = [];
            checkoutForm.discount = 0;
            checkoutForm.note = '';
            checkoutForm.idempotency_key = '';
            paymentModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('Point of Sale')" />

    <div>
        <PageHeader
            :title="t('Point of Sale (POS)')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('POS') }]"
        >
            <template #actions>
                <button
                    type="button"
                    class="btn btn-sm btn-light me-2"
                    :title="isFullscreen ? t('Exit Full Screen') : t('Full Screen')"
                    :aria-label="isFullscreen ? t('Exit Full Screen') : t('Full Screen')"
                    @click="toggleFullscreen"
                >
                    <i :class="isFullscreen ? 'feather icon-minimize' : 'feather icon-maximize'" />
                </button>
                <div v-if="session" class="d-inline-flex align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success py-2 px-3">
                        {{ t('Open Register') }}: {{ session.location_name }} ({{ t('Opening') }}: {{ formatMoney(session.opening_cash) }})
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="closeModal = true">
                        {{ t('Close Register') }}
                    </button>
                </div>
            </template>
        </PageHeader>

        <div v-if="!session" class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <Card :title="t('Open POS Register Session')">
                    <form @submit.prevent="openSession">
                        <SelectInput
                            v-model="openForm.location_id"
                            :label="t('Store / Location')"
                            :options="locations.map((l) => ({ value: l.id, label: l.name }))"
                            :error="openForm.errors.location_id"
                            required
                        />
                        <TextInput
                            v-model="openForm.opening_cash"
                            type="number"
                            step="0.01"
                            min="0"
                            :label="t('Opening Cash Balance')"
                            :error="openForm.errors.opening_cash"
                            required
                        />
                        <TextArea v-model="openForm.note" :label="t('Opening Note (optional)')" :rows="2" />
                        <button type="submit" class="btn btn-primary w-100 mt-2" :disabled="openForm.processing">
                            {{ t('Start POS Session') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>

        <div v-else class="row g-3">
            <div class="col-lg-7">
                <Card>
                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <div class="input-group input-group-sm">
                                <input
                                    v-model="searchQuery"
                                    type="search"
                                    class="form-control"
                                    :placeholder="t('Search products by name or SKU...')"
                                    @keyup.enter="fetchProducts(false)"
                                />
                                <button type="button" class="btn btn-outline-primary" @click="fetchProducts(false)">
                                    {{ t('Search') }}
                                </button>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="input-group input-group-sm">
                                <input
                                    ref="barcodeInput"
                                    v-model="barcodeQuery"
                                    type="text"
                                    class="form-control"
                                    autocomplete="off"
                                    :aria-label="t('Barcode')"
                                    :placeholder="t('Scan barcode & press Enter...')"
                                    @keyup.enter="fetchProducts(true)"
                                />
                                <button type="button" class="btn btn-outline-secondary" :aria-label="t('Find by barcode')" @click="fetchProducts(true)">
                                    <i class="fas fa-barcode" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <div v-if="scanError" class="alert alert-warning py-1 px-2 small mb-2">{{ scanError }}</div>

                    <div v-if="loadingProducts" class="text-center py-4 text-muted small">{{ t('Loading products...') }}</div>

                    <div v-else class="row g-2" style="max-height: 62vh; overflow-y: auto;">
                        <div v-for="prod in catalog" :key="prod.id" class="col-sm-6 col-md-4">
                            <button
                                type="button"
                                class="card h-100 w-100 text-start border hover-shadow p-2 btn btn-light"
                                @click="handleProductClick(prod)"
                            >
                                <img
                                    v-if="prod.thumbnail_url"
                                    :src="prod.thumbnail_url"
                                    :alt="prod.name"
                                    class="rounded mb-2 w-100"
                                    style="height: 90px; object-fit: cover;"
                                />
                                <div class="fw-semibold small text-truncate">{{ prod.name }}</div>
                                <div class="d-flex justify-content-between align-items-center mt-1 small">
                                    <span class="text-primary fw-bold">{{ formatMoney(prod.price) }}</span>
                                    <span class="badge bg-secondary-subtle text-dark">{{ t('Stock') }}: {{ prod.stock_qty }}</span>
                                </div>
                            </button>
                        </div>
                        <div v-if="!catalog.length" class="col-12 text-center text-muted py-5">
                            {{ t('No products found for this search/location.') }}
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Current Sale')" class="mb-3">
                    <div class="d-flex gap-2 mb-3">
                        <div class="flex-grow-1">
                            <SelectInput
                                v-model="checkoutForm.customer_id"
                                :label="t('Customer')"
                                :options="customerList.map((c) => ({ value: c.id, label: `${c.name} (${c.phone || c.email})` }))"
                                :placeholder="t('Walk-in Customer')"
                            />
                        </div>
                        <div class="d-flex align-items-end mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" @click="customerModal = true">+</button>
                        </div>
                    </div>

                    <div v-if="cart.length" class="table-responsive mb-3" style="max-height: 240px; overflow-y: auto;">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Item') }}</th>
                                    <th style="width: 75px">{{ t('Qty') }}</th>
                                    <th class="text-end">{{ t('Total') }}</th>
                                    <th />
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in cart" :key="item.key">
                                    <td>
                                        <div class="fw-medium">{{ item.name }}</div>
                                        <div class="text-muted">{{ formatMoney(item.price) }}</div>
                                    </td>
                                    <td>
                                        <input
                                            v-model.number="item.qty"
                                            type="number"
                                            min="1"
                                            step="1"
                                            class="form-control form-control-sm px-1"
                                            :aria-label="t('Quantity')"
                                            @blur="item.qty = Math.max(1, Math.floor(Number(item.qty) || 1))"
                                        />
                                    </td>
                                    <td class="text-end fw-semibold">{{ formatMoney(item.price * item.qty) }}</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-xs btn-outline-danger" @click="removeFromCart(item.key)">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-center text-muted small py-4 border rounded mb-3">
                        {{ t('Click any product on the left to add it to the cart.') }}
                    </p>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <TextInput v-model.number="checkoutForm.discount" type="number" step="0.01" min="0" :label="t('Discount')" />
                        </div>
                        <div class="col-6">
                            <SelectInput
                                v-model="checkoutForm.payment_method"
                                :label="t('Payment')"
                                :options="[
                                    { value: 'cash', label: t('Cash') },
                                    { value: 'card', label: t('Card') },
                                ]"
                            />
                        </div>
                    </div>

                    <div class="border-top pt-2 mb-3">
                        <div class="d-flex justify-content-between small text-muted">
                            <span>{{ t('Subtotal') }}</span>
                            <span>{{ formatMoney(subtotal) }}</span>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold mt-1">
                            <span>{{ t('Payable Total') }}</span>
                            <span class="text-primary">{{ formatMoney(total) }}</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn btn-success w-100"
                        :disabled="!cart.length || checkoutForm.processing"
                        @click="openPayment"
                    >
                        <i class="feather icon-credit-card me-1" />{{ t('Pay') }} {{ formatMoney(total) }}
                        <span v-if="itemCount" class="small opacity-75">({{ t(':count items', { count: itemCount }) }})</span>
                    </button>
                </Card>
            </div>
        </div>

        <Modal :show="Boolean(variationModalProduct)" :title="variationModalProduct?.name || ''" @close="variationModalProduct = null">
            <div v-if="variationModalProduct" class="list-group">
                <button
                    v-for="v in variationModalProduct.variations"
                    :key="v.id"
                    type="button"
                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                    @click="addToCart(variationModalProduct, v)"
                >
                    <span>
                        <strong>{{ v.sku }}</strong>
                        <span v-if="v.barcode" class="small text-muted ms-2">({{ v.barcode }})</span>
                    </span>
                    <span class="fw-semibold text-primary">
                        {{ formatMoney(v.price) }} · {{ t('Stock') }}: {{ v.stock_qty }}
                    </span>
                </button>
            </div>
        </Modal>

        <Modal :show="paymentModal" :title="t('Take Payment')" @close="paymentModal = false">
            <form @submit.prevent="submitCheckout">
                <div class="text-center mb-3">
                    <div class="small text-muted">{{ t('Amount Due') }}</div>
                    <div class="fs-2 fw-bold text-primary">{{ formatMoney(total) }}</div>
                </div>
                <div class="btn-group w-100 mb-3" role="group" :aria-label="t('Payment Method')">
                    <button
                        v-for="method in [{ value: 'cash', label: t('Cash'), icon: 'fas fa-money-bill-wave' }, { value: 'card', label: t('Card'), icon: 'far fa-credit-card' }]"
                        :key="method.value"
                        type="button"
                        class="btn"
                        :class="checkoutForm.payment_method === method.value ? 'btn-primary' : 'btn-outline-primary'"
                        @click="checkoutForm.payment_method = method.value"
                    >
                        <i :class="method.icon" class="me-1" />{{ method.label }}
                    </button>
                </div>
                <template v-if="checkoutForm.payment_method === 'cash'">
                    <TextInput v-model="tendered" type="number" step="0.01" min="0" :label="t('Cash Received')" />
                    <div class="d-flex justify-content-between fs-5 mb-2">
                        <span>{{ t('Change') }}</span>
                        <span class="fw-bold" :class="tenderShort ? 'text-danger' : 'text-success'">{{ formatMoney(changeDue) }}</span>
                    </div>
                    <div v-if="tenderShort" class="small text-danger mb-2">{{ t('Cash received is less than the amount due.') }}</div>
                </template>
                <TextArea v-model="checkoutForm.note" :label="t('Note (optional)')" :rows="2" />
                <div v-if="Object.keys(checkoutForm.errors).length" class="alert alert-danger small py-2">
                    <div v-for="(message, key) in checkoutForm.errors" :key="key">{{ message }}</div>
                </div>
                <button type="submit" class="btn btn-success w-100" :disabled="checkoutForm.processing || tenderShort">
                    {{ checkoutForm.processing ? t('Processing...') : t('Complete Sale & Print Receipt') }}
                </button>
            </form>
        </Modal>

        <Modal :show="closeModal" :title="t('Close POS Session')" @close="closeModal = false">
            <form @submit.prevent="submitCloseSession">
                <TextInput
                    v-model="closeForm.closing_cash"
                    type="number"
                    step="0.01"
                    min="0"
                    :label="t('Counted Closing Cash')"
                    :error="closeForm.errors.closing_cash"
                    required
                />
                <TextArea v-model="closeForm.note" :label="t('Closing Note (optional)')" :rows="2" />
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-danger btn-sm" :disabled="closeForm.processing">{{ t('Close Register') }}</button>
                </div>
            </form>
        </Modal>

        <Modal :show="customerModal" :title="t('Quick Add Customer')" @close="customerModal = false">
            <form @submit.prevent="createQuickCustomer">
                <div v-if="customerError" class="alert alert-danger small py-2">{{ customerError }}</div>
                <TextInput v-model="newCustomerForm.name" :label="t('Name')" required />
                <TextInput v-model="newCustomerForm.phone" :label="t('Phone')" />
                <TextInput v-model="newCustomerForm.email" type="email" :label="t('Email (optional)')" />
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">{{ t('Save Customer') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
