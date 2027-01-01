# Component lifecycle & hooks

## Кратко

Жизненный цикл компонента — путь от создания до удаления из DOM. Vue вызывает **хуки жизненного цикла** на каждом его этапе, чтобы дать коду выполниться в нужный момент.

Схема со слайда:

```text
Renderer encounters component
        │
        ├── setup (Composition API)
        ├── beforeCreate (Options API)
        ▼
   Init Options API
        ├── created
        ▼
   Has pre-compiled template?
        ├── NO ──► Compile template on-the-fly ──┐
        │ YES ◄──────────────────────────────────┘
        ▼
   beforeMount
        ▼
   Initial render: create & insert DOM nodes
        ├── mounted
        ▼
   Mounted ──(when data changes)──► beforeUpdate → re-render and patch → updated ↺
        │
        └──(when component is unmounted)──► beforeUnmount → unmounted → Unmounted
```

## Этапы

1. **Создание.** Рендерер встречает компонент: в Composition API вызывается `setup()`, в Options API — `beforeCreate`, затем инициализируются опции и вызывается `created`.
2. **Компиляция шаблона.** В SFC-проектах шаблон уже скомпилирован при сборке; если шаблон задан строкой в рантайме — компилируется «на лету» (нужен полный билд Vue).
3. **Монтирование.** `beforeMount` → создание и вставка DOM-узлов → `mounted`.
4. **Обновление.** При изменении реактивных данных: `beforeUpdate` → перерисовка и patch → `updated`. Этот цикл может повторяться много раз.
5. **Размонтирование.** `beforeUnmount` → удаление компонента → `unmounted`.

## Хуки: Options API vs Composition API

| Этап | Options API | Composition API |
|---|---|---|
| До создания | `beforeCreate` | — (код в `setup()`) |
| После создания | `created` | — (код в `setup()`) |
| Перед монтированием | `beforeMount` | `onBeforeMount` |
| После монтирования | `mounted` | `onMounted` |
| Перед обновлением DOM | `beforeUpdate` | `onBeforeUpdate` |
| После обновления DOM | `updated` | `onUpdated` |
| Перед размонтированием | `beforeUnmount` | `onBeforeUnmount` |
| После размонтирования | `unmounted` | `onUnmounted` |

В Vue 3 у Composition API нет хуков `onBeforeCreate` и `onCreated` — всё, что в Options API делают в `beforeCreate` / `created`, в `<script setup>` пишут прямо в теле `setup`.

## Пример

```vue
<script setup>
import {
  ref,
  onBeforeMount,
  onMounted,
  onBeforeUpdate,
  onUpdated,
  onBeforeUnmount,
  onUnmounted,
} from 'vue'

const count = ref(0)

console.log('setup')

onBeforeMount(() => console.log('onBeforeMount'))
onMounted(() => console.log('onMounted'))
onBeforeUpdate(() => console.log('onBeforeUpdate'))
onUpdated(() => console.log('onUpdated'))
onBeforeUnmount(() => console.log('onBeforeUnmount'))
onUnmounted(() => console.log('onUnmounted'))
</script>

<template>
  <button type="button" @click="count++">Кликов: {{ count }}</button>
</template>
```

Порядок вывода в консоль:

- при монтировании: `setup` → `onBeforeMount` → `onMounted`;
- при каждом клике: `onBeforeUpdate` → `onUpdated`;
- при удалении компонента из дерева: `onBeforeUnmount` → `onUnmounted`.

## Что делать в каких хуках

- **`setup()` / `created`** — начальная инициализация состояния, вычисления; DOM ещё недоступен.
- **`onMounted` (`mounted`)** — DOM уже в документе: можно обращаться к `ref`-ссылкам на элементы, подключать сторонние библиотеки, делать запросы к API. У родителя срабатывает после монтирования дочерних компонентов.
- **`onBeforeUpdate`** — перед перерисовкой: DOM ещё со старыми данными.
- **`onUpdated`** — после перерисовки: DOM уже обновлён. Не стоит менять в нём реактивное состояние — это легко приводит к бесконечному циклу обновлений.
- **`onBeforeUnmount` / `onUnmounted`** — очистка ресурсов: `clearInterval`, снятие обработчиков событий, отписки.
- **`watch` / `computed`** вместо `onUpdated` — для реакции на изменение данных.

## Нюансы

- **Переименования из Vue 2:** `beforeDestroy` → `beforeUnmount`, `destroyed` → `unmounted`.
- **Хуки — опциональны:** рендерер просто вызывает их, если они зарегистрированы.
- **`onMounted` не гарантирует завершение дочерних асинхронных операций** — он говорит только о том, что DOM смонтирован.
- **`<KeepAlive>`** добавляет свои хуки `activated` / `deactivated` — для кэшируемых компонентов.
- **SSR** добавляет серверный хук `onServerPrefetch`.

## Связанные темы

- **L4 → [Как создать SFC-компонент?](04-sfc-component.md)** — пример с `onMounted` внутри SFC.
- **L3 → [`v-if` и `v-show`](../L3/02-v-if-v-show.md)** — при переключении `v-if` компонент монтируется заново и проходит полный цикл.
- **L3 → [Микрозадачи и `nextTick`](../L3/11-nexttick-and-update-timing.md)** — когда DOM-обновления применяются относительно хуков и `nextTick`.

### Полезные ссылки

- Lifecycle Hooks: <https://vuejs.org/guide/essentials/lifecycle.html>
- Composition API: Lifecycle Hooks: <https://vuejs.org/api/composition-api-lifecycle.html>
- Options API: Lifecycle Hooks: <https://vuejs.org/api/options-lifecycle.html>
