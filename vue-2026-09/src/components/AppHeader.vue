<template>
  <header class="header">
    <div class="container header__inner">
      <a class="logo" href="#">🛍️ DevShop</a>

      <nav class="nav">
        <a class="nav__link nav__link--active" href="#">Главная</a>
        <a class="nav__link" href="#">Каталог</a>
        <a class="nav__link" href="#">О нас</a>
      </nav>

      <button class="cart-button" type="button">
        Корзина <span class="cart-button__count">0</span>
      </button>
    </div>
  </header>
</template>

<style scoped>
.container {
  width: 100%;
  max-width: 1120px;
  margin: 0 auto;
  padding: 0 20px;
}

.header {
  background: #ffffff;
  border-bottom: 1px solid #e5e7eb;
}

.header__inner {
  display: flex;
  align-items: center;
  gap: 24px;
  min-height: 64px;
}

.logo {
  font-size: 20px;
  font-weight: 700;
  color: #111827;
  text-decoration: none;
}

.nav {
  display: flex;
  gap: 20px;
  margin-right: auto;
}

.nav__link {
  font-size: 15px;
  color: #6b7280;
  text-decoration: none;
}

.nav__link:hover {
  color: #111827;
}

.nav__link--active {
  color: #111827;
  font-weight: 600;
}

.cart-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  font: inherit;
  font-size: 14px;
  color: #fff;
  background: #2563eb;
  border: none;
  border-radius: 8px;
  cursor: pointer;
}

.cart-button:hover {
  background: #1d4ed8;
}

.cart-button__count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 5px;
  font-size: 12px;
  font-weight: 600;
  color: #2563eb;
  background: #fff;
  border-radius: 999px;
}

@media (max-width: 640px) {
  .header__inner {
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 12px;
    padding-bottom: 12px;
  }

  .nav {
    order: 3;
    width: 100%;
    margin-right: 0;
  }

  .cart-button {
    margin-left: auto;
  }
}
</style>
