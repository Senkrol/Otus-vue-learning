# Расширяемый

## Кратко
Два пути расширения, и оба простые:

1. **Плагин Vue** — у фреймворка довольно простой API для написания плагинов (`app.use()` + функция `install`).
2. **Обычный custom hook** — всегда можно обойтись composable'ом, **без** создания плагина.

Именно эти две возможности дают почву для **большой экосистемы** Vue.

## Плагин: минимальный API
Плагин — это объект с методом `install` (или просто функция). Всё, что он делает, — получает экземпляр приложения и регистрирует в нём то, что нужно.

```js
// plugins/myPlugin.js
export const myPlugin = {
  install(app, options = {}) {
    // 1. глобальный компонент
    app.component('AppBadge', Badge);

    // 2. глобальная директива
    app.directive('focus', {
      mounted: (el) => el.focus(),
    });

    // 3. глобально доступные данные/функции через inject
    app.provide('apiBase', options.apiBase ?? '/api');

    // 4. свойства на this (Options API) — реже, но бывает
    app.config.globalProperties.$formatDate = (d) => d.toLocaleDateString();

    // 5. глобальные настройки/обработчики ошибок
    app.config.errorHandler = (err) => console.error('[app]', err);
  },
};
```

Подключение — одна строка на всё приложение:
```js
// main.js
import { createApp } from 'vue';
import App from './App.vue';
import { myPlugin } from './plugins/myPlugin';

createApp(App)
  .use(myPlugin, { apiBase: 'https://api.example.com' })
  .mount('#app');
```

Использование:
```vue
<script setup>
import { inject } from 'vue';

const apiBase = inject('apiBase');
</script>

<template>
  <div><AppBadge /> <!-- компонент из плагина --></div>
</template>
```

## Что умеет `app`
| Возможность | Назначение |
|-------------|------------|
| `app.component()` | глобальный компонент (в т. ч. из другой библиотеки) |
| `app.directive()` | глобальная директива |
| `app.provide()` | значение, доступное через `inject()` во всех компонентах |
| `app.config.globalProperties` | свойства/методы для глобальной доступности |
| `app.config.errorHandler` | глобальная обработка ошибок |
| `app.use()` | установка плагина |

`app.mixin()` тоже существует, но считается **устаревшим подходом** — используйте composables.

## Хук вместо плагина
Если плагин нужен только для переиспользования логики — часто **достаточно composable**: меньше кода, нет глобальной регистрации, ничего не «магичит».

```js
// composables/useApi.js — вместо плагина
import { inject, ref } from 'vue';

export function useApi() {
  const base = inject('apiBase', '/api'); // работает и с provide из плагина

  const request = async (path, init) => {
    const res = await fetch(base + path, init);
    if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
    return res.json();
  };

  return { request };
}
```

```vue
<script setup>
import { useApi } from '@/composables/useApi';

const { request } = useApi();
const items = ref([]);
items.value = await request('/items');
</script>
```

## Когда плагин, когда хук
| Нужно | Выбор |
|-------|-------|
| Логика для нескольких компонентов | **composable** |
| Регистрация глобального компонента/директивы | плагин |
| Общая настройка на всё приложение (URL API, i18n, тема) | плагин |
| Интеграция «низкоуровневого» поведения (роутер, стор) | плагин |
| Утилита вроде `formatDate`, `useCounter` | composable (или `utils`) |
| Публикация своей библиотеки для других | плагин + composables |

Правило: **плагин для глобальной регистрации/конфигурации, хук для логики.** Хук почти всегда проще — начните с него, плагин делайте, когда действительно нужно «встроиться» в приложение.

## Экосистема
Официальные и популярные расширения:
- **vue-router** — маршрутизация;
- **Pinia** — управление состоянием;
- **vue-i18n** — локализация;
- **Vue Test Utils** — тестирование компонентов;
- **VueUse** — сотни готовых composables;
- UI-библиотеки: **Vuetify**, **Element Plus**, **PrimeVue**, **Naive UI**;
- **Vue DevTools**, **unplugin-vue-components**, **vite-plugin-vue-devtools** (есть в нашем проекте).

Все они устанавливаются через `createApp(...).use(...)` и/или дают свои composables.

## Нюансы
- `app.use()` до `mount()` — плагин должен быть установлен до монтирования.
- Плагин создаётся один раз, а **состояние** должно быть на экземпляр приложения: не держите `ref` в модуле плагина, если он должен быть локальным для приложения.
- `app.config.globalProperties` доступно только через `this` (Options API); в `<script setup>` предпочтительнее `inject` или composable.
- Не превращайте плагин в «свалку»: одна ответственность на плагин.
- Для нескольких приложений на странице плагины нужно устанавливать в каждое отдельно.