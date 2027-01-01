# Как создать компонент?

## Кратко

Компонент можно создать и зарегистрировать одним вызовом, передав **имя** и **объект компонента**:

```js
Vue.component(name, componentObject)
```

```js
// Определяем новый компонент, названный button-counter
Vue.component('button-counter', {
  data: function () {
    return {
      count: 0
    }
  },
  template: '<button v-on:click="count++">Счётчик кликов — {{ count }}</button>'
})
```

- **`name`** — имя тега, под которым компонент будет доступен в шаблонах (`<button-counter>`);
- **`componentObject`** — объект с опциями компонента: `data`, `template`, методами, хуками жизненного цикла и т. д.;
- **`data: function () { return { count: 0 } }`** — обязательно функция, а не объект: так у каждого экземпляра компонента будет собственный объект состояния.

> ⚠️ `Vue.component()` — это **глобальный API Vue 2**. В Vue 3 его заменил метод экземпляра приложения `app.component()` (см. [Глобальная регистрация](02-global-registration.md)): глобальные API перенесены на `app`, чтобы неиспользуемые компоненты можно было выкидывать при сборке (tree-shaking).

## Как это выглядит в Vue 3

Тот же компонент, зарегистрированный глобально в Vue 3:

```js
// main.js
import { createApp } from 'vue'
import App from './App.vue'

const app = createApp(App)

app.component('button-counter', {
  data() {
    return { count: 0 }
  },
  template: '<button @click="count++">Счётчик кликов — {{ count }}</button>',
})

app.mount('#app')
```

Синтаксис шаблона и опции те же (`v-on:click` — полная форма, `@click` — сокращение), меняется только способ регистрации.

### Нюанс: опция `template` и сборка

В проекте на Vite используется **runtime-only** сборка Vue — компилятора шаблонов в ней нет, поэтому опция `template: '...'` в рантайме не скомпилируется (будет предупреждение). Для строковых шаблонов нужен либо полный билд (`vue/dist/vue.esm-bundler.js`), либо функция `render`.

В SFC-проектах компоненты описывают в `.vue`-файлах — шаблон компилируется на этапе сборки:

```vue
<!-- components/ButtonCounter.vue -->
<script setup>
import { ref } from 'vue'

const count = ref(0)
</script>

<template>
  <button @click="count++">Счётчик кликов — {{ count }}</button>
</template>
```

```vue
<!-- использование -->
<script setup>
import ButtonCounter from '@/components/ButtonCounter.vue'
</script>

<template>
  <ButtonCounter />
</template>
```

## Сравнение подходов

| | Объект компонента (Options API) | Single-File Component (`.vue`) |
|---|---|---|
| Где описывается | в JS-файле, `Vue.component` / `app.component` | отдельный файл `*.vue` |
| Шаблон | строка в опции `template` или функция `render` | блок `<template>` |
| Логика | опции `data`, `methods`, `computed`… | `<script setup>` (Composition API) |
| Стили | нет (или отдельный CSS) | `<style scoped>` |
| Компиляция шаблона | в рантайме (нужен полный билд) | заранее, при сборке |
| Подключение | глобально на `app` | локальный `import` |

## Нюансы

- **`data` — функция.** Если вернуть общий объект, все экземпляры компонента разделят одно состояние.
- **Имя компонента** лучше давать многословное и в kebab-case (`button-counter`), чтобы оно не конфликтовало с будущими HTML-тегами.
- **Точка входа.** В Vue 3 компоненты регистрируются на конкретном `app`, а не глобально на весь `Vue`.

## Связанные темы

- **L4 → [Глобальная регистрация компонентов](02-global-registration.md)** — `app.component()` в Vue 3.
- **L4 → [Что такое компонент?](01-what-is-component.md)** — компонент как экземпляр Vue.
- **L2 → [Собственная система шаблонов](../L2/04-template-system.md)** — шаблоны, `setup()` и `<script setup>`.

### Полезные ссылки

- Component Registration: <https://vuejs.org/guide/components/registration.html>
- Vue 2 → Vue 3 Migration Guide: Global API: <https://v3-migration.vuejs.org/breaking-changes/global-api.html>
