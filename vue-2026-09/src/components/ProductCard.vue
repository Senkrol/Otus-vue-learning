<script setup>
defineProps({
  product: {
    type: Object,
    required: true,
  },
})

function formatPrice(price) {
  return `${price.toLocaleString('ru-RU')} ₽`
}
</script>

<template>
  <article class="product-card">
    <div class="product-card__image" :style="{ background: product.bg }">
      <span class="product-card__emoji">{{ product.emoji }}</span>
    </div>

    <div class="product-card__body">
      <span class="product-card__category">{{ product.category }}</span>
      <h2 class="product-card__title">{{ product.title }}</h2>

      <div class="product-card__footer">
        <span class="product-card__price">{{ formatPrice(product.price) }}</span>
        <button class="product-card__button" type="button">В корзину</button>
      </div>
    </div>
  </article>
</template>

<style scoped>
.product-card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
}

.product-card__image {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 150px;
}

.product-card__emoji {
  font-size: 56px;
  line-height: 1;
}

.product-card__body {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 14px 16px 16px;
}

.product-card__category {
  margin-bottom: 4px;
  font-size: 12px;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.product-card__title {
  margin: 0 0 14px;
  font-size: 16px;
  font-weight: 600;
  line-height: 1.35;
  color: #111827;
}

.product-card__footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: auto;
}

.product-card__price {
  font-size: 17px;
  font-weight: 700;
  color: #111827;
  white-space: nowrap;
}

.product-card__button {
  padding: 8px 12px;
  font: inherit;
  font-size: 13px;
  font-weight: 500;
  color: #fff;
  background: #2563eb;
  border: none;
  border-radius: 8px;
  cursor: pointer;
}

.product-card__button:hover {
  background: #1d4ed8;
}
</style>
