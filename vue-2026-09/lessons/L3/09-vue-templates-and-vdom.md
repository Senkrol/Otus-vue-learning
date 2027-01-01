# Vue и шаблоны: `<template>` → VNode → DOM

## Кратко

Секция `<template>` в Vue — это **не готовый HTML для браузера**, а исходник для компилятора.

```text
<template>
  <h1>Hello, {{ name }}!</h1>
</template>
        │
        ▼
   компилятор Vue
        │
        ▼
 render-функция
        │
        ▼
   createElement(...)
        │
        ▼
      VNode
        │
        ▼
      VDOM
        │
        ▼
      DOM
```

Итоговая цепочка на слайде:

```text
<template> → компилятор → createElement(...) → VNode → VDOM → DOM
```

---

## Что происходит с `<template>`

### В однофайловом компоненте (`.vue`)

```vue
<template>
  <h1>Hello, {{ name }}!</h1>
</template>

<script setup>
const name = 'Username';
</script>
```

- `<template>` разбирает `@vue/compiler-sfc` во время сборки (Vite + `@vitejs/plugin-vue`).
- На выходе получается **render-функция**, а не HTML-файл.
- В браузер уходит уже JavaScript-код компонента.

### `<template>` как группировка

Внутри шаблона `<template>` может группировать элементы без создания лишнего DOM-узла:

```vue
<template v-if="isLoggedIn">
  <h1>Профиль</h1>
  <p>Добро пожаловать!</p>
</template>
```

В DOM не появится `<template>`-обёртка — только `<h1>` и `<p>`.

### Нативный `<template>` в HTML

Не путать с HTML-элементом `<template>`: его содержимое инертно и не отображается, пока его не клонируют через JavaScript. Во Vue `<template>` в SFC — это синтаксис шаблона, который компилируется.

---

## Компиляция шаг за шагом

1. **Parse.** Компилятор разбирает шаблон в AST: элементы, атрибуты, текстовые узлы, выражения.
2. **Transform.** Обрабатывает директивы (`v-if`, `v-for`, `v-bind`, `v-on` и т. д.) и строит оптимизированное дерево.
3. **Codegen.** Генерирует render-функцию с вызовами `createElementVNode` / `createElementBlock` / `createTextVNode`.
4. **Render.** При монтировании и обновлении render-функция создаёт **VNode**.
5. **Patch.** Vue сравнивает новый VDOM со старым и применяет минимальные изменения к реальному DOM.

---

## Пример компиляции

Шаблон:

```vue
<template>
  <h1>Hello, {{ name }}!</h1>
</template>
```

Упрощённый результат компиляции:

```js
import {
  toDisplayString as _toDisplayString,
  openBlock as _openBlock,
  createElementBlock as _createElementBlock,
} from 'vue';

export function render(_ctx, _cache) {
  return (
    _openBlock(),
    _createElementBlock(
      'h1',
      null,
      'Hello, ' + _toDisplayString(_ctx.name) + '!',
      1 /* TEXT */,
    )
  );
}
```

Что видно в коде:

- `{{ name }}` превратилось в `toDisplayString(_ctx.name)`;
- `createElementBlock('h1', ...)` создаёт VNode;
- `1 /* TEXT */` — **patch flag**: при обновлении Vue знает, что у этого узла меняется только текст.

После первого рендера в DOM появится:

```html
<div id="app">
  <h1>Hello, Username!</h1>
</div>
```

---

## VNode

**VNode (virtual node)** — обычный JavaScript-объект, описывающий узел интерфейса.

Упрощённо:

```js
{
  type: 'h1',              // тег или компонент
  props: { class: 'title' },
  children: 'Hello!',
  key: null,
  shapeFlag: 1,            // тип узла: элемент, текст, компонент...
  patchFlag: 1,            // что может измениться
  dynamicProps: null,
  el: null,                // ссылка на реальный DOM после монтирования
}
```

VNode можно создать и вручную через `h()`:

```js
import { h } from 'vue';

const vnode = h('h1', { class: 'title' }, 'Hello!');
```

**VDOM** — это дерево VNode. При обновлении Vue строит новое дерево и сравнивает его с предыдущим.

---

## Оптимизации компилятора

Vue 3 не просто превращает шаблон в цепочку `createElement`. Компилятор оптимизирует render-функцию:

### Static hoisting

Статичные части выносятся за пределы render-функции и переиспользуются:

```js
const _hoisted_1 = { class: 'static' };
const _hoisted_2 = ['title'];
```

Статический VNode может кэшироваться и не создаваться заново на каждом рендере.

### Patch flags

Каждый динамический узел получает флаги:

- `TEXT` — меняется текст;
- `PROPS` — меняются пропсы;
- `CLASS` — меняется класс;
- `STYLE` — меняется стиль;
- и другие.

Благодаря флагам Vue не сравнивает всё дерево целиком, а обновляет только то, что действительно может измениться.

### Block tree

Динамические узлы собираются в отдельные массивы (`dynamicChildren`). При обновлении diff идёт по ним, а не по всему дереву.

### Кэширование обработчиков

Inline-обработчики могут кэшироваться:

```js
_cache[0] || (_cache[0] = ($event) => count++)
```

### Tree-shaking

В итоговый бандл попадают только те helper-функции, которые реально использованы в шаблоне.

---

## Директивы → что генерируется

| В шаблоне | Во что превращается |
|---|---|
| `{{ name }}` | `toDisplayString(name)` |
| `v-bind:title="msg"` | `{ title: msg }` в props VNode |
| `v-on:click="handler"` | `{ onClick: handler }` |
| `v-if` | тернарный оператор с ветками |
| `v-for` | `renderList(items, ...)` |
| `v-model` на компоненте | `modelValue` + `onUpdate:modelValue` |
| `v-html` | проп `innerHTML` |
| `v-show` | runtime-директива, меняющая `style.display` |
| `v-text` | проп `textContent` |

Это связывает предыдущие темы: директивы — синтаксис шаблона, который компилятор переводит в обычные props, вызовы и JavaScript-конструкции.

---

## Когда шаблон компилируется

### Сборка (обычный путь)

В проекте с Vite:

```text
.vue → @vitejs/plugin-vue → @vue/compiler-sfc → render-функция → бандл
```

Плюсы:

- компиляция один раз при сборке;
- меньше runtime-кода;
- ошибки шаблона видны на этапе сборки.

### Runtime-компиляция

Если передать компоненту строку `template`, нужен **полный build** Vue с компилятором:

```js
createApp({
  template: '<h1>Hello, {{ name }}</h1>',
  setup: () => ({ name: 'Vue' }),
});
```

- В runtime-only сборке (`vue.runtime.esm-bundler.js`) такого компилятора нет — Vue предупредит, что runtime-компиляция не поддерживается.
- Runtime-компиляция использует `new Function`, что может конфликтовать с CSP.
- В SFC этот путь не нужен: шаблон компилируется заранее.

### In-DOM шаблоны

Если шаблон берётся из HTML-разметки страницы, браузер сначала парсит его как обычный HTML:

- имена атрибутов приводятся к нижнему регистру;
- некоторые конструкции могут ломаться.

Поэтому в проектах предпочитают SFC.

---

## Vue и реальный DOM

- При **монтировании** Vue создаёт DOM-узлы по VNode.
- При **обновлении** сравнивает новый VDOM со старым и патчит только изменения.
- Обновления реактивных зависимостей **батчатся** и применяются в microtask.
- `await nextTick()` дожидается применения патча к DOM, но браузерный кадр может быть отрисован позже.
- `:key` помогает алгоритму diff правильно сопоставлять узлы списка.
- VDOM не отменяет style/layout/paint — он лишь сокращает количество DOM-операций.

---

## Частые ошибки и мифы

| Миф | На самом деле |
|---|---|
| `<template>` — это HTML, который видит браузер | в SFC это исходник для компилятора |
| `<template>` создаёт лишний DOM-элемент | как группировка — не создаёт |
| Шаблон компилируется в браузере у пользователя | в SFC — на этапе сборки |
| VNode — это DOM-элемент | это JS-объект-описание; DOM появляется после patch |
| VDOM всегда быстрее прямых DOM-операций | он сокращает число операций, но не гарантирует абсолютную скорость |
| Можно безопасно компилировать любой пользовательский шаблон | это исполнение кода; недоверенные шаблоны опасны |
| `template` в SFC и нативный `<template>` — одно и то же | это разные вещи с разным поведением |

---

## Проверь себя

1. Что происходит с `<template>` в `.vue`-файле при сборке?
2. Чем VNode отличается от DOM-элемента?
3. Зачем нужны patch flags?
4. Почему в SFC не нужна runtime-компиляция шаблона?
5. Что произойдёт, если передать `template` строкой в runtime-only сборке Vue?
6. Создаёт ли `<template v-if>` лишний элемент в DOM?
7. Как предыдущие директивы (`v-if`, `v-for`, `v-bind`, `v-on`) выглядят после компиляции?

---

## Ссылки

- Vue.js — Template Syntax: <https://vuejs.org/guide/essentials/template-syntax.html>
- Vue.js — Rendering Mechanism: <https://vuejs.org/guide/extras/rendering-mechanism.html>
- Vue.js — Render Functions & JSX: <https://vuejs.org/guide/extras/render-function.html>
- Vue.js — `h()`: <https://vuejs.org/api/render-function.html#h>
- Предыдущая тема: [L3 → HTML, DOM и Critical Rendering Path](08-html-dom-critical-rendering-path.md)
- Следующая тема: [L3 → VDOM: overview и reconciliation](10-vdom-reconciliation.md)
- Шаблоны и директивы: [L2 → Система шаблонов](../L2/04-template-system.md)
