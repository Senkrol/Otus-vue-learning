import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useCartStore = defineStore('cart', () => {
    // id товара → количество в корзине
    const items = ref({});

    const quantity = (productId) => items.value[productId] ?? 0;

    const add = (productId) => {
        items.value[productId] = quantity(productId) + 1;
    };

    const remove = (productId) => {
        const next = quantity(productId) - 1;

        // на нуле товар полностью убирается из корзины
        if (next <= 0) {
            delete items.value[productId];
        } else {
            items.value[productId] = next;
        }
    };

    const totalQuantity = computed(() =>
        Object.values(items.value).reduce((sum, count) => sum + count, 0)
    );

    return { items, quantity, add, remove, totalQuantity };
});
