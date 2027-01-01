<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductFilters from '@/Components/Filters/ProductFilters.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps({
    products: {
        type: Array,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const emptyFilters = {
    search: '',
    category: '',
    price_from: '',
    price_to: '',
};

const draft = reactive({ ...emptyFilters, ...props.filters });

const hasActiveFilters = computed(() =>
    ['search', 'category', 'price_from', 'price_to'].some((key) => (props.filters[key] ?? '') !== '')
);

const applyFilters = () => {
    const params = {};
    for (const [key, value] of Object.entries(draft)) {
        const normalized = typeof value === 'string' ? value.trim() : value;
        if (normalized !== '') {
            params[key] = normalized;
        }
    }

    // без preserveState страница после применения пересоздаётся, и draft снова берётся из filters
    router.get(route('products'), params, {
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    Object.assign(draft, emptyFilters);
    applyFilters();
};
</script>

<template>

    <Head title="Товары" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <ProductFilters
                    v-model:search="draft.search"
                    v-model:category="draft.category"
                    v-model:price-from="draft.price_from"
                    v-model:price-to="draft.price_to"
                    class="mb-6"
                    :categories="categories"
                    @apply="applyFilters"
                    @reset="resetFilters"
                />

                <p v-if="products.length === 0" class="text-gray-600">
                    {{ hasActiveFilters ? 'По заданным фильтрам ничего не найдено.' : 'Товаров пока нет.' }}
                </p>

                <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <ProductCard v-for="product in products" :key="product.id" :product="product" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
