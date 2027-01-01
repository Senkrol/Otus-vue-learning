# L3 — Реактивность

Разбор системы реактивности Vue 3: как создавать потоки реактивности и в чём разница между инструментами.

## 📌 Темы

| # | Тема | Файл |
|---|------|------|
| 1 | `ref()` или `reactive()`? | [01-ref-vs-reactive.md](01-ref-vs-reactive.md) |
| 2 | `v-show` и `v-if` | [02-v-if-v-show.md](02-v-if-v-show.md) |
| 3 | `v-bind` | [03-v-bind.md](03-v-bind.md) |
| 4 | `v-on` | [04-v-on.md](04-v-on.md) |
| 5 | `v-html` | [05-v-html.md](05-v-html.md) |
| 6 | `v-for` | [06-v-for.md](06-v-for.md) |
| 7 | `$0` в консоли браузера | [07-console-dollar-zero.md](07-console-dollar-zero.md) |
| 8 | HTML, DOM и Critical Rendering Path | [08-html-dom-critical-rendering-path.md](08-html-dom-critical-rendering-path.md) |
| 9 | Vue и шаблоны: `<template>` → VNode → DOM | [09-vue-templates-and-vdom.md](09-vue-templates-and-vdom.md) |
| 10 | VDOM: overview и reconciliation | [10-vdom-reconciliation.md](10-vdom-reconciliation.md) |
| 11 | Что раньше: рендер или `setTimeout`? Микрозадачи и `nextTick` | [11-nexttick-and-update-timing.md](11-nexttick-and-update-timing.md) |
| 12 | CSS во Vue: `scoped` | [12-css-scoped.md](12-css-scoped.md) |
| 13 | CSS во Vue: препроцессоры | [13-css-preprocessors.md](13-css-preprocessors.md) |
| 14 | `v-bind()` в CSS: реактивные стили | [14-css-v-bind.md](14-css-v-bind.md) |

---

### Как это связано с предыдущими уроками

- **L2 → [Система реактивности](../L2/05-reactivity.md)** — декларативный подход: поток реактивности → логика → отображение.
- **L1 → [Proxies](../L1/reactivity/04-proxies.md)** — механизм, на котором построен `reactive()`.
- **L1 → [WeakMap](../L1/reactivity/03-weakmap.md)** — кэш «исходный объект → прокси».

### Полезные ссылки

- Reactivity Fundamentals: <https://vuejs.org/guide/essentials/reactivity-fundamentals.html>
- Reactivity API: <https://vuejs.org/api/reactivity-core.html>
