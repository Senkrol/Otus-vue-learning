<script setup>
import { computed } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useCartStore } from '@/Stores/cart';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const cart = useCartStore();
const quantity = computed(() => cart.quantity(props.product.id));

const formatPrice = (price) =>
    new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(price);
</script>

<template>
    <article class="flex flex-col bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
        <p v-if="product.category" class="mb-1 text-xs uppercase tracking-wide text-gray-400">
            {{ product.category }}
        </p>

        <h3 class="font-semibold text-lg text-gray-900">{{ product.name }}</h3>

        <p class="mt-2 flex-1 text-sm text-gray-600">{{ product.description }}</p>

        <p class="mt-4 font-semibold text-gray-900">{{ formatPrice(product.price) }}</p>

        <div class="mt-4">
            <PrimaryButton v-if="quantity === 0" type="button" @click="cart.add(product.id)">
                В корзину
            </PrimaryButton>

            <div v-else class="flex items-center gap-3">
                <SecondaryButton type="button" aria-label="Убрать одну штуку" @click="cart.remove(product.id)">
                    −
                </SecondaryButton>

                <span class="min-w-6 text-center font-semibold text-gray-900">{{ quantity }}</span>

                <SecondaryButton type="button" aria-label="Добавить одну штуку" @click="cart.add(product.id)">
                    +
                </SecondaryButton>
            </div>
        </div>
    </article>
</template>
