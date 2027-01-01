# Что раньше: рендер или `setTimeout`? Микрозадачи и `nextTick`

## Кратко

Код со слайда:

```vue
<script setup>
import { onMounted, reactive, ref } from 'vue'

const text = ref('init')

function update() {
  text.value = 'updated' + Math.random()
  setTimeout(() => console.log(document.querySelector('h1').textContent), 0)
  // update -> rerender -> log
}
</script>

<template>
  <button @click="update">Update</button>
  <h1>{{ text }}</h1>
</template>

<style scoped></style>
```

Что происходит по клику:

1. **`update()`** выполняется синхронно: `text.value = ...` меняет ref и запускает реактивность, но DOM Vue обновит **не сразу**, а поставит рендер в очередь.
2. **`setTimeout(..., 0)`** только регистрирует макрозадачу — колбэк будет вызван позже.
3. `update()` завершается, стек пуст → выполняются **микрозадачи**, среди которых очередь рендера Vue: компонент перерисовывается, `<h1>` получает новое значение.
4. Только потом срабатывает **макрозадача** из `setTimeout` — `querySelector('h1')` уже видит обновлённый DOM.

**Ответ:** раньше срабатывает ре-рендер Vue (микрозадача), чем колбэк `setTimeout(..., 0)` (макротаска), поэтому в консоль выведется новое значение:

```text
updated0.7384651234567
```

а не `init`. Комментарий на слайде `// update -> rerender -> log` описывает именно этот порядок.

**Как правильно во Vue:** вместо `setTimeout(..., 0)` тот же вывод делают через `nextTick(...)` — см. раздел [`nextTick`](#nexttick).

---

## Порядок шагов на диаграмме

```text
click
  │
  ▼
update()                            ← синхронный код
  ├─ text.value = 'updated…'        → trigger (реактивность)
  │     └─ queueJob(component)      → Promise.then(flushJobs) — микрозадача
  ├─ setTimeout(cb, 0)              → макрозадача зарегистрирована
  └─ return
  │
  ▼  стек вызовов пуст → очередь микрозадач
flushJobs() → render → patch → <h1>.textContent = 'updated…'
  │
  ▼  очередь макрозадач
cb() → console.log(document.querySelector('h1').textContent) → 'updated…'
```

Ключевая идея: **Vue обновляет DOM асинхронно**. Изменение состояния лишь помечает компонент «грязным» и планирует его обновление в микрозадаче. Всё, что выполняется в следующих макрозадачах (`setTimeout`), уже видит пропатченный DOM.

---

## Event loop в двух словах

Сначала выполняется весь синхронный код. Затем — **все** микрозадачи, и только затем — одна макрозадача, после чего цикл повторяется.

| Что | Примеры | Когда выполняется |
|---|---|---|
| Синхронный код | тело обработчика события, код модуля | сразу |
| Микрозадачи | `Promise.then`, `queueMicrotask`, `MutationObserver`, **очередь рендера Vue и `nextTick`** | после текущего стека, до следующей макротаски |
| Макрозадачи | `setTimeout`, `setInterval`, события, сетевые колбэки | на следующих итерациях event loop |

Для нашего кода это значит:

```js
text.value = 'updated'; // 1. синхронно
setTimeout(fn, 0);        // 2. макрозадача
// 3. микрозадача Vue → DOM обновлён
// 4. fn() → DOM уже новый
```

`setTimeout(fn, 0)` — это **не** «выполнить сразу»: это «выполнить в следующей макротаске», когда все микрозадачи уже отработали. Браузер может дополнительно ограничивать минимальную задержку (около 4 мс при вложенных таймерах), но на порядок «после микрозадач» это не влияет.

---

## Почему Vue не обновляет DOM синхронно

Несколько изменений состояния за один тик должны привести к **одному** ре-рендеру. Для этого планировщик Vue:

- собирает обновления компонентов в очередь (`queueJob`), отбрасывая дубликаты;
- сбрасывает очередь один раз в микрозадаче (`Promise.resolve().then(flushJobs)`).

Упрощённая модель внутренностей Vue 3:

```js
const resolvedPromise = Promise.resolve();
let currentFlushPromise = null;

function queueJob(job) {
  queue.push(job);
  if (!currentFlushPromise) {
    currentFlushPromise = resolvedPromise.then(flushJobs);
  }
}
```

Например:

```js
text.value = 'a';
text.value = 'b';
text.value = 'c';
// компонент перерисуется один раз — со значением 'c'
```

Если же читать DOM сразу после присваивания — там ещё старое значение:

```js
function update() {
  text.value = 'updated' + Math.random();
  console.log(document.querySelector('h1').textContent); // 'init'
}
```

---

## `nextTick`

`nextTick` ждёт, пока Vue применит все запланированные обновления к DOM:

```js
import { nextTick, ref } from 'vue';

const text = ref('init');

async function update() {
  text.value = 'updated' + Math.random();

  console.log(document.querySelector('h1').textContent); // 'init' — DOM ещё старый
  await nextTick();
  console.log(document.querySelector('h1').textContent); // 'updated…' — DOM уже новый
}
```

`nextTick()` возвращает Promise, который резолвится после `flushJobs` (или сразу, если обновлений нет). Это официальный способ «дождаться рендера», а не деталь реализации.

### Форма с колбэком — как правильнее

На втором слайде тот же пример переписан через `nextTick` с колбэком:

```vue
<script setup>
import { nextTick, onMounted, reactive, ref } from 'vue'

const text = ref('init')

function update() {
  text.value = 'updated' + Math.random()
  nextTick(() => console.log(document.querySelector('h1').textContent))
  // update -> rerender -> log
}
</script>

<template>
  <button @click="update">Update</button>
  <h1>{{ text }}</h1>
</template>

<style scoped></style>
```

`nextTick(cb)` ставит колбэк в ту же микрозадачу после `flushJobs`, поэтому DOM к этому моменту уже пропатчен:

```text
updated0.7384651234567
```

`await nextTick()` и `nextTick(cb)` — одно и то же ожидание, просто в разных формах:

- `await nextTick()` — когда после ожидания нужно продолжить выполнение функции;
- `nextTick(cb)` — когда после рендера нужно выполнить одно действие (как на слайде).

Если в функции уже используется `await nextTick()`, код после него гарантированно увидит обновлённый DOM.

### Почему `nextTick`, а не `setTimeout(..., 0)`

| | `setTimeout(cb, 0)` | `nextTick(cb)` |
|---|---|---|
| Что ждёт | следующую макрозадачу | конкретно очередь обновлений Vue (`flushJobs`) |
| Гарантия, что DOM обновлён | косвенная: микрозадачи выполняются раньше макрозадач | прямая: `nextTick` резолвится после flush |
| Лишний проход event loop | да, целая макротаска | нет, та же микрозадача |
| Порядок относительно других таймеров и отрисовки | зависит от очереди макрозадач | сразу после патча, до отрисовки кадра |
| Намерение в коде | «небольшая задержка» | «выполнить после обновления DOM» |

`setTimeout(..., 0)` в первом примере даёт правильный вывод только потому, что макрозадачи всегда идут после микрозадач, — это совпадение с планировщиком Vue, а не гарантия. `nextTick` — документированный API именно для ожидания рендера.

### С template ref

Чаще DOM читают не через `querySelector`, а через template ref:

```vue
<script setup>
import { nextTick, ref } from 'vue';

const text = ref('init');
const titleEl = ref(null);

async function update() {
  text.value = 'updated' + Math.random();
  await nextTick();
  console.log(titleEl.value.textContent); // 'updated…'
}
</script>

<template>
  <button @click="update">Update</button>
  <h1 ref="titleEl">{{ text }}</h1>
</template>
```

### `onUpdated`

Хук `onUpdated` вызывается после того, как компонент пропатчил DOM, — то есть тоже до колбэка `setTimeout`:

```js
import { onUpdated } from 'vue';

onUpdated(() => {
  console.log('DOM обновлён:', titleEl.value.textContent);
});
```

Но `onUpdated` — про жизненный цикл компонента, а `nextTick` — про ожидание внутри конкретного действия. Для «сделать что-то после изменения состояния» используют `nextTick`.

---

## Что будет выведено в разных вариантах

| Код в `update()` | Консоль | Почему |
|---|---|---|
| `text.value = 'updated'; console.log(el.textContent)` | `init` | рендер ещё в очереди микрозадач |
| `text.value = 'updated'; setTimeout(() => console.log(el.textContent), 0)` | `updated…` | макротаска после микрозадач, DOM уже пропатчен |
| `text.value = 'updated'; nextTick(() => console.log(el.textContent))` | `updated…` | колбэк `nextTick` выполняется после `flushJobs` |
| `text.value = 'updated'; await nextTick(); console.log(el.textContent)` | `updated…` | `nextTick` ждёт `flushJobs` |
| `text.value = 'updated'; queueMicrotask(() => console.log(el.textContent))` | `updated…` | очередь рендера Vue была поставлена **раньше** этой микрозадачи |
| `await nextTick(); text.value = 'updated'; console.log(el.textContent)` | `init` | изменили после ожидания — рендер снова в очереди |
| `setTimeout(() => { text.value = 'updated'; console.log(el.textContent); }, 0)` | `init` | обновление состояния и чтение DOM — в одном синхронном блоке |

Нюанс с `queueMicrotask` и `Promise.resolve().then(...)`: они сработают после рендера Vue только потому, что Vue поставил свою микрозадачу раньше (в момент присваивания). Это следствие порядка планирования, а не гарантия контракта — для надёжности используйте `nextTick()`.

---

## Что важно знать про код со слайда

- `document.querySelector('h1')` ищет `<h1>` **во всём документе**, а не в пределах компонента. Если таких элементов несколько — вернётся первый; надёжнее template ref.
- В шаблоне `<h1>{{ text }}</h1>` читает `text`, поэтому компонент подписан на этот ref и рендер действительно планируется.
- Импорты `onMounted` и `reactive` в сниппетах не используются — это остатки от других примеров, на поведение они не влияют.
- Если значение меняется, но **не используется** в шаблоне, ре-рендер не планируется — DOM и так не менялся.
- Вывод `Math.random()` зависит от запуска: это всегда строка вида `updated0.XXXXXX…`, конкретные цифры разные.

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| Читать DOM сразу после изменения состояния | видно старое значение (`init`) | `await nextTick()` или template ref после `nextTick` |
| Считать `setTimeout(..., 0)` синхронным | код в таймере выполняется позже всего обработчика | помнить: это макрозадача |
| Ждать рендер через `setTimeout(..., 0)` | обычно срабатывает, но это совпадение с планировщиком, а не API | `nextTick(cb)` или `await nextTick()` |
| Ожидать ре-рендер на каждое присваивание | Vue батчит изменения в одной микрозадаче | это оптимизация, а не баг |
| Забыть `await` перед `nextTick()` | чтение DOM происходит сразу, без ожидания | `await nextTick()` |
| Ожидать, что `nextTick` дождётся таймеров или `fetch` | он ждёт только очередь обновлений Vue | для асинхронных операций — обычный `await` / `Promise` |
| Надеяться на `querySelector('h1')` в компоненте с несколькими `<h1>` | читается/меняется первый элемент на странице | `ref` на нужный элемент |

---

## Мини-практика

1. Соберите компонент со слайда, откройте Console и кликните по кнопке. Убедитесь, что выводится `updated…` с новым числом.
2. Замените `setTimeout(...)` на синхронный `console.log(document.querySelector('h1').textContent)` — увидите `init`.
3. Верните `setTimeout` и добавьте перед ним `console.log` — убедитесь, что порядок вывода: сначала `init`, потом `updated…`.
4. Замените `setTimeout` на `nextTick(cb)` (как на втором слайде) — результат `updated…`.
5. Замените `nextTick(cb)` на `await nextTick()` и чтение через template ref — результат тот же.
6. В `update()` присвойте `text.value` три раза подряд и проверьте через `onUpdated`, что ре-рендер произошёл один раз.

Проверь себя:

1. Почему `setTimeout(..., 0)` видит уже обновлённый DOM, а синхронный `console.log` сразу после присваивания — нет?
2. Что выведет компонент со слайда после клика? Может ли в консоль попасть `init`?
3. `setTimeout(fn, 0)` — микрозадача или макротаска?
4. Чем `nextTick` надёжнее, чем `setTimeout(..., 0)`? В чём разница между `nextTick(cb)` и `await nextTick()`?
5. Почему три изменения `text.value` подряд дают один ре-рендер?
6. Почему `onUpdated` срабатывает раньше колбэка `setTimeout`?
7. В каком случае ре-рендер компонента вообще не запланируется, даже если `text.value` изменился?

---

## Ссылки

- Vue.js — `nextTick`: <https://vuejs.org/api/general.html#nexttick>
- Vue.js — Reactivity in Depth: <https://vuejs.org/guide/extras/reactivity-in-depth.html>
- Vue.js — Lifecycle Hooks (`onUpdated`): <https://vuejs.org/api/composition-api-lifecycle.html#onupdated>
- MDN — Microtask guide: <https://developer.mozilla.org/en-US/docs/Web/API/HTML_DOM_API/Microtask_guide>
- MDN — `setTimeout()`: <https://developer.mozilla.org/en-US/docs/Web/API/Window/setTimeout>
- Предыдущая тема: [L3 → VDOM: overview и reconciliation](10-vdom-reconciliation.md)
- Связанная тема: [L2 → Система реактивности](../L2/05-reactivity.md)
- Связанная тема: [L3 → Vue и шаблоны: `<template>` → VNode → DOM](09-vue-templates-and-vdom.md)
