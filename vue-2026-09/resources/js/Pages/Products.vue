<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    products: {
        type: Array,
        required: true,
    },
});

const formatPrice = (price) =>
    new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(price);
</script>

<template>
    <Head title="Товары" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Товары</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <p v-if="products.length === 0" class="text-gray-600">
                    Товаров пока нет.
                </p>

                <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="product in products"
                        :key="product.id"
                        class="flex flex-col bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <h3 class="font-semibold text-lg text-gray-900">{{ product.name }}</h3>

                        <p class="mt-2 flex-1 text-sm text-gray-600">{{ product.description }}</p>

                        <p class="mt-4 font-semibold text-gray-900">{{ formatPrice(product.price) }}</p>
                    </article>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
