# Как создать SFC-компонент?

## Кратко

**SFC** (*Single-File Component*, однофайловый компонент) — компонент, описанный в отдельном файле с расширением **`.vue`**.

Файл может содержать три корневых тега (блока):

| Блок | Назначение | Обязателен |
|---|---|---|
| `<template>` | вёрстка компонента | хотя бы один из `template` / `script` |
| `<script>` | логика и данные | хотя бы один из `template` / `script` |
| `<style>` | стили компонента | нет |

- **Порядок корневых тегов роли не играет** — `<script>` может идти до `<template>`, `<style>` — первым и т. д.
- Каждый блок компилируется сборщиком (Vite + `@vitejs/plugin-vue`): шаблон — в рендер-функцию, скрипт — в JS-модуль, стили — в CSS.

## Пример

```vue
<!-- components/UserCard.vue -->
<script setup>
import { ref } from 'vue'

const likes = ref(0)
</script>

<template>
  <article class="user-card">
    <h3>{{ likes }}</h3>
    <button type="button" @click="likes++">👍</button>
  </article>
</template>

<style scoped>
.user-card {
  padding: 12px;
  border: 1px solid #ddd;
  border-radius: 8px;
}
</style>
```

## Пример со слайда: «Как выглядит SFC-компонент?»

```vue
<template>
  <h1>It works</h1>
</template>

<style lang="scss">
h1 {
  color: #333;
}
</style>

<script setup>
import { onMounted } from 'vue';

onMounted(() => console.log('header is mounted'))
</script>
```

Разбор:

- **Порядок блоков** — `<template>`, `<style>`, `<script setup>`: теги можно располагать в любом порядке, на работу компонента это не влияет.
- **`<style lang="scss">`** — атрибут `lang` включает препроцессор SCSS (см. [L3 → CSS-препроцессоры](../L3/13-css-preprocessors.md)). Здесь нет `scoped`, поэтому правило `h1` глобальное; с `scoped` оно действовало бы только на этот компонент.
- **`<script setup>`** — Composition API: хук `onMounted` из `vue` вызовется один раз после монтирования компонента в DOM, и в консоль попадёт `header is mounted`.
- **Шаблон и логика связаны** — всё, что объявлено в `<script setup>`, доступно в `<template>`.

## Вынос содержимого в отдельный файл

Если содержимое какого-либо корневого тега становится очень большим, его можно вынести в отдельный файл, а во `.vue` указать путь к нему через атрибут `src`:

```vue
<!-- components/UserCard.vue -->
<template src="./user-card.html"></template>
<script src="./user-card.js"></script>
<style src="./user-card.css" scoped></style>
```

- `<template src>` — путь к файлу с разметкой (`.html`);
- `<script src>` — путь к файлу с логикой (`.js`);
- `<style src>` — путь к файлу со стилями (`.css`, `.scss` и т. п.); атрибуты вроде `scoped` работают как обычно.

Это удобно для больших шаблонов или стилей, но чаще всего содержимое оставляют в одном `.vue`-файле — так компонент проще воспринимать целиком.

## Нюансы

- **`<script setup>`** — современный синтаксис: всё, что объявлено в блоке, автоматически доступно в `<template>`. Можно комбинировать с обычным `<script>` (например, для `export default` / имени компонента) — тогда `<script setup>` идёт в паре с ним.
- **Блоков `<style>` может быть несколько** (`<style>` и ещё один `<style scoped>`), а вот `<template>` и `<script setup>` — по одному.
- **Корневых узлов в шаблоне может быть несколько** — Vue 3 поддерживает фрагменты (несколько элементов верхнего уровня без общей обёртки).
- **Файл `.vue` не откроется в браузере напрямую** — его должен скомпилировать сборщик (в проекте это Vite).

## Связанные темы

- **L4 → [Как создать компонент?](03-creating-component.md)** — объект компонента vs SFC.
- **L3 → [CSS во Vue: `scoped`](../L3/12-css-scoped.md)** — как работают стили в `.vue`.
- **L3 → [CSS во Vue: препроцессоры](../L3/13-css-preprocessors.md)** — атрибут `lang` у `<style>`.
- **L2 → [Собственная система шаблонов](../L2/04-template-system.md)** — устройство шаблонов и `<script setup>`.

### Полезные ссылки

- Single-File Components: <https://vuejs.org/guide/introduction.html#single-file-components>
- SFC Syntax Specification: <https://vuejs.org/api/sfc-spec.html>
