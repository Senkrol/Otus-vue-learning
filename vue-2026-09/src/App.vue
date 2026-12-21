<template>
  <div class="page">
    <AppHeader />

    <main class="main">
      <div class="container">
        <section class="intro">
          <h1 class="intro__title">Популярные товары</h1>
          <p class="intro__subtitle">
            Подборка товаров, которые чаще всего заказывают в этом месяце.
          </p>
        </section>

        <section class="products">
          <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </section>
      </div>
    </main>

    <AppFooter />
  </div>
</template>


<script setup>
import { ref } from 'vue'
import AppHeader from '@/components/AppHeader.vue'
import AppFooter from '@/components/AppFooter.vue'
import ProductCard from '@/components/ProductCard.vue'

const products = ref([
  {
    id: 1,
    title: 'Беспроводные наушники Air Beat',
    category: 'Электроника',
    price: 4990,
    emoji: '🎧',
    bg: '#e0f2fe',
  },
  {
    id: 2,
    title: 'Механическая клавиатура KeyPro',
    category: 'Электроника',
    price: 7490,
    emoji: '⌨️',
    bg: '#ede9fe',
  },
  {
    id: 3,
    title: 'Термокружка Steel 500 мл',
    category: 'Дом и кухня',
    price: 1290,
    emoji: '☕',
    bg: '#fee2e2',
  },
  {
    id: 4,
    title: 'Рюкзак городской Urban 20 л',
    category: 'Аксессуары',
    price: 3290,
    emoji: '🎒',
    bg: '#dcfce7',
  },
  {
    id: 5,
    title: 'Настольная лампа Soft Light',
    category: 'Дом и кухня',
    price: 2190,
    emoji: '💡',
    bg: '#fef9c3',
  },
  {
    id: 6,
    title: 'Умные часы Pulse S2',
    category: 'Электроника',
    price: 9990,
    emoji: '⌚',
    bg: '#fce7f3',
  },
])
</script>



<style scoped>
.page {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  color: #1f2937;
  background: #f8fafc;
}

.container {
  width: 100%;
  max-width: 1120px;
  margin: 0 auto;
  padding: 0 20px;
}

.main {
  flex: 1;
  padding: 32px 0 48px;
}

.intro {
  margin-bottom: 24px;
}

.intro__title {
  margin: 0 0 8px;
  font-size: 28px;
  line-height: 1.2;
  color: #111827;
}

.intro__subtitle {
  margin: 0;
  font-size: 15px;
  color: #6b7280;
}

.products {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(220px, 100%), 1fr));
  gap: 20px;
}

@media (max-width: 640px) {
  .intro__title {
    font-size: 24px;
  }
}
</style>
