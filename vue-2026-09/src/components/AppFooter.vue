<template>
  <footer class="footer">
    <div class="container footer__inner">
      <span>© 2026 DevShop</span>
      <span>Учебный проект на Vue 3</span>
    </div>
  </footer>
</template>

<style scoped>
.container {
  width: 100%;
  max-width: 1120px;
  margin: 0 auto;
  padding: 0 20px;
}

.footer {
  padding: 16px 0;
  font-size: 13px;
  color: #6b7280;
  background: #ffffff;
  border-top: 1px solid #e5e7eb;
}

.footer__inner {
  display: flex;
  justify-content: space-between;
  gap: 16px;
}

@media (max-width: 640px) {
  .footer__inner {
    flex-direction: column;
    gap: 4px;
  }
}
</style>
