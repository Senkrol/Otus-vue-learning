# События (custom events)

## Кратко

**События используются для коммуникации дочернего элемента с родительским.** Если данные идут вниз через props, то обратно — снизу вверх — через события.

В дочернем компоненте событие создаётся и вызывается через `emit`:

```vue
<script setup>
const emit = defineEmits()

function updateValue() {
  emit('value-updated', 'new value')
}
</script>

<template>
  <button @click="updateValue">Update value</button>
</template>
```

- **`defineEmits()`** — макрос `<script setup>`, объявляющий события компонента; возвращает функцию `emit`.
- **`emit('value-updated', 'new value')`** — первым аргументом имя события, дальше — данные (payload), которые уходят родителю.
- **Родитель слушает событие** через `v-on` / `@`: `@value-updated="handler"`.

## Как это работает

```vue
<!-- дочерний компонент: components/ValueEditor.vue -->
<script setup>
const emit = defineEmits(['value-updated'])

function updateValue() {
  emit('value-updated', 'new value')
}
</script>

<template>
  <button type="button" @click="updateValue">Update value</button>
</template>
```

```vue
<!-- родитель -->
<script setup>
import { ref } from 'vue'
import ValueEditor from '@/components/ValueEditor.vue'

const value = ref('old value')

function onValueUpdated(newValue) {
  value.value = newValue
}
</script>

<template>
  <p>{{ value }}</p>
  <ValueEditor @value-updated="onValueUpdated" />
</template>
```

1. Пользователь нажимает кнопку в дочернем компоненте → вызывается `updateValue`.
2. `emit('value-updated', 'new value')` отправляет событие наверх с payload `'new value'`.
3. Родитель ловит его слушателем `@value-updated="onValueUpdated"` — аргумент `newValue` равен `'new value'`.
4. Родитель сам решает, что делать с данными (здесь — обновляет свой `ref`).

## Объявление событий

`defineEmits` может принимать массив имён или объект с валидацией:

```js
// массив — просто список имён событий
const emit = defineEmits(['value-updated', 'cancel'])

// объект — с описанием и валидацией
const emit = defineEmits({
  'value-updated': (value) => typeof value === 'string',
  cancel: null, // без валидации
})
```

- **Массив имён** — документирует события компонента; Vue предупредит, если `emit` вызван с необъявленным именем.
- **Объект** — значение свойства либо `null` (не валидировать), либо функция-валидатор: получает переданные аргументы и возвращает `boolean`.
- **Валидация только в dev-режиме** и только предупреждением в консоль — сам `emit` всё равно сработает.
- **`defineEmits` — компиляторный макрос:** не нужно импортировать из `vue`, работает только в `<script setup>`.

## Слушатель в родителе

Пример со слайда — **в родительском компоненте слушаем событие**:

```vue
<script setup>
import Child from './Child.vue'

function handler(payload) {
  // обрабатываем событие
}
</script>

<template>
  <child @value-updated="handler"></child>
</template>
```

- **`@value-updated="handler"`** — подписка на событие `value-updated` дочернего компонента.
- **`payload`** — данные, переданные в `emit('value-updated', payload)`: Vue сам передаст их первым аргументом в `handler`.

Другие формы записи слушателя:

```vue
<template>
  <!-- обработчик-метод -->
  <ValueEditor @value-updated="onValueUpdated" />

  <!-- инлайновое выражение -->
  <ValueEditor @value-updated="(v) => (value = v)" />

  <!-- один аргумент можно передать в ref напрямую -->
  <ValueEditor @value-updated="value = $event" />
</template>
```

- **`@value-updated="onValueUpdated"`** — метод получает все аргументы, переданные в `emit`.
- **`$event`** — первый (или единственный) payload события.
- **Несколько аргументов:** `emit('change', value, index)` → `function onChange(value, index) {}`.
- **Имена событий — kebab-case:** `value-updated`; в шаблоне пишется так же. CamelCase-имена `@valueUpdated` тоже работают в SFC-шаблонах, но kebab-case рекомендуется.
- **События не всплывают как DOM-события** — см. раздел [«События Vue не всплывают!»](#события-vue-не-всплывают).

### `$event` как payload

> **Терминология.** В документации Vue данные, передаваемые в `emit`, называют **аргументами события** (`emit(eventName, ...args)`); слово **payload** — общепринятый синоним «данных события» (в нативных DOM-событиях аналог — `CustomEvent.detail`). Если аргументов несколько, payload — это вся их совокупность, а `$event` в инлайн-обработчике — только первый.

Пример со слайда — вызов обработчиков с аргументами прямо в шаблоне:

```vue
@toggle="toggleTodo(item.id)"
@set-text="setText(item.id, $event)"
```

В контексте списка:

```vue
<TodoItem
  v-for="item in todos"
  :key="item.id"
  :item="item"
  @toggle="toggleTodo(item.id)"
  @set-text="setText(item.id, $event)"
/>
```

Разбор:

- **`@toggle="toggleTodo(item.id)"`** — в инлайновом обработчике метод вызывается с **своими** аргументами: `item.id` берётся из текущей итерации `v-for` в родителе. Payload события (`emit('toggle', item.id)`) тут не используется — он был бы доступен как `$event`. Можно было бы написать `@toggle="toggleTodo($event)"` или просто `@toggle="toggleTodo"` (тогда метод получит payload первым аргументом).
- **`@set-text="setText(item.id, $event)"`** — комбинированный вызов: первый аргумент (`item.id`) задаёт родитель, второй — **`$event`**, т. е. payload, переданный ребёнком в `emit('set-text', newText)`. Если ребёнок делает `emit('set-text', text)`, то `setText(todoId, text)` получит и id, и новый текст.
- **`$event` для пользовательского события — это payload `emit`.** Vue подставляет в `$event` второй аргумент `emit(...)`:

```js
// ребёнок
emit('set-text', newText)          // в родителе: $event === newText
```

- **Для нативных DOM-событий `$event` — это объект `Event`:** `@keyup="onKey($event)"` → `event.target.value`, `event.key` и т. п. А для события, объявленного через `defineEmits`, `$event` — то, что передано в `emit`.
- **Несколько аргументов в `emit`:** `$event` содержит **только первый** из них. `emit('set-text', text, index)` → в `@set-text="onSetText"` метод получит оба аргумента `(text, index)`; в инлайне с `$event` второй аргумент потеряется — используйте стрелку: `@set-text="(...args) => setText(item.id, ...args)"`.
- **Инлайн-обработчик — это всегда функция от `$event`:** `@set-text="setText(item.id, $event)"` компилируется в `$event => setText(item.id, $event)`, поэтому `setText` вызывается в момент события, а не при рендере.
- **`@toggle="toggleTodo(item.id)"` vs `$emit('toggle', item.id)`:** оба подхода рабочие — либо родитель берёт id из своего контекста `v-for`, либо ребёнок передаёт его в payload и родитель использует `$event`/аргумент метода. Главное — не передавать одно и то же дважды.

## Пример со слайда: чекбокс TodoItem — `@input` и `$emit`

```vue
<template>
  <li class="child">
    <div class="view">
      <input
        type="checkbox"
        class="toggle"
        :checked="item.isCompleted"
        @input="$emit('toggle', item.id)"
      />
      <label>{{ item.title }}</label>
      <button class="destroy"></button>
    </div>
    <div class="input-container">
      <input id="edit-todo-input" type="text" class="edit" />
      <label class="visually-hidden" for="edit-todo-input">Edit Todo Input</label>
    </div>
  </li>
</template>

<script setup>
const props = defineProps(["item", "id"]);

defineEmits(["toggle"]);
</script>
```

Разбор ключевых мест:

### `:checked="item.isCompleted"` и `@input`

- **`:checked="item.isCompleted"`** — состояние чекбокса берётся из prop (односторонне, сверху вниз). Это не `v-model`: `v-model` попытался бы **записать** в `item.isCompleted`, а изменять prop нельзя.
- **`@input`** — нативное DOM-событие `<input>`: срабатывает при каждом переключении чекбокса (в том числе с клавиатуры — пробелом). Для чекбоксов часто используют и `@change`; `@input` быстрее реагирует на клик.
- Внутри обработчика не меняем проп, а испускаем своё событие `$emit('toggle', item.id)`: родитель сам переключит `isCompleted`.

### `$emit('toggle', item.id)` в шаблоне

- **`$emit`** — встроенный метод экземпляра компонента, доступен прямо в шаблоне. `@input="$emit('toggle', item.id)"` — инлайновый обработчик: при `input` вызывается `emit` с именем события `'toggle'` и payload `item.id`.
- **`$emit('toggle', item.id)` = `emit('toggle', item.id)`** из `<script setup>`: это одно и то же. В скрипте берут `const emit = defineEmits(['toggle'])` и вызывают `emit('toggle', item.id)`, а в шаблоне можно писать `$emit(...)` без объявления переменной.
- **`defineEmits(["toggle"])`** — объявляет событие `toggle` у компонента. Тогда родительское `@toggle="..."` будет слушателем компонента, а не провалившимся DOM-атрибутом.
- **Полезная нагрузка:** родителю нужно знать, какой именно todo переключили, поэтому в `emit` вторым аргументом передаётся `item.id` — его и получит `toggleTodo(todoId)`.

### Родитель: `TodoApp.vue` (слайд)

```vue
<template>
  <section class="todoapp">
    <TodoInput @add-todo="addTodo" />
    <main class="main">
      <TodoToggleAll />
      <ul class="todo-list">
        <TodoItem
          v-for="item in todos"
          :key="item.id"
          :item="item"
          @toggle="toggleTodo"
        />
      </ul>
    </main>
    <TodoFilter />
  </section>
</template>
```

```js
// обработчик события toggle от TodoItem
function toggleTodo(todoId) {
  const item = todos.find((t) => t.id === todoId);

  item.isCompleted = !item.isCompleted;
}
```

Разбор:

- **`<TodoInput @add-todo="addTodo" />`** — дочерний `TodoInput` испускает событие `add-todo`, родитель добавляет новый todo.
- **`v-for="item in todos"`** — рендер списка карточек `TodoItem`; каждой передаётся `:item="item"` и ключ `:key="item.id"`.
- **`@toggle="toggleTodo"`** — родитель подписан на событие `toggle` от `TodoItem`; в `toggleTodo` прилетает payload события (id todo).
- **`todos.find((t) => t.id === todoId)`** — находим нужный элемент массива.
- **`item.isCompleted = !item.isCompleted`** — мутируем **своё** состояние родителя (не prop ребёнка). Так как `todos` реактивен, Vue перерисует список, и `TodoItem` получит обновлённый prop `item`.

### Удаление todo: `findIndex` и `splice`

Слайд с обработчиком удаления:

```js
function deleteTodo(todoId) {
  const index = todos.findIndex((t) => t.id === todoId);

  todos.splice(index, 1);
}
```

- **`todos.findIndex((t) => t.id === todoId)`** — ищет **индекс** первого элемента, у которого `id` совпадает с `todoId`; если не нашёл — возвращает `-1`.
- **`todos.splice(index, 1)`** — удаляет **1 элемент** начиная с позиции `index` (подробнее ниже).

#### Что такое `splice`

```js
array.splice(start, deleteCount, ...itemsToInsert)
```

| Параметр | Что означает |
|---|---|
| `start` | индекс, с которого начать изменение; отрицательный — отсчёт от конца (`-1` — последний элемент) |
| `deleteCount` | сколько элементов удалить (если `0` — ничего не удаляется; если не указан — удаляется всё до конца массива) |
| `...itemsToInsert` | элементы, которые нужно вставить начиная с `start` (необязательно) |

**`splice` изменяет исходный массив** (мутирующий метод) и **возвращает массив удалённых элементов** (пустой, если ничего не удалено).

```js
const arr = ['a', 'b', 'c', 'd']

arr.splice(1, 2)          // → ['b', 'c'], arr стал ['a', 'd']
arr.splice(1, 0, 'x')     // → [], arr стал ['a', 'x', 'd'] (вставка без удаления)
arr.splice(1, 1, 'y', 'z')// → ['x'], arr стал ['a', 'y', 'z', 'd'] (замена)
arr.splice(-1, 1)         // → ['d'], удалён последний элемент
arr.splice(1)             // → всё начиная с индекса 1, arr стал ['a']
```

#### Применение в `deleteTodo`

```js
const removed = todos.splice(index, 1)
console.log(removed) // массив из одного удалённого todo
```

- **`splice(index, 1)`** — удалить один элемент с найденным индексом. Исходный массив `todos` меняется «на месте».
- **Реактивность Vue 3:** `splice` — один из мутационных методов массива; так как `todos` в реактивном состоянии, Vue видит изменение и перерисовывает список, а `computed` `left` пересчитывается.
- **⚠️ Осторожно с `index === -1`!** `findIndex` вернёт `-1`, если элемента нет, и `todos.splice(-1, 1)` удалит **последний элемент** — классический баг. Нужна проверка:

```js
function deleteTodo(todoId) {
  const index = todos.findIndex((t) => t.id === todoId)
  if (index === -1) return

  todos.splice(index, 1)
}
```

- **`splice(index)` без второго аргумента** удалит всё от `index` до конца — в `deleteTodo` обязательно указывать `1`.
- **`splice` vs `slice`:** `slice(start, end)` не мутирует исходный массив и возвращает копию; `splice` — мутирует и возвращает удалённое.
- **Альтернатива без мутации — `filter`:**

```js
todos.value = todos.value.filter((t) => t.id !== todoId)
```

  Здесь создаётся новый массив и присваивается в `ref`. Для `reactive`-массива простое `todos = ...` не подойдёт — переменная начнёт ссылаться на новый (нереактивный) массив; там используют `splice` или держат массив в свойстве `reactive`-объекта.
- **`toSpliced` (ES2023):** безопасная копия-версия `splice` — `todos.value = todos.value.toSpliced(index, 1)` — не мутирует исходный массив.
- **Одинаковые id:** `findIndex` вернёт первый; для надёжности id должны быть уникальны (`key` во `v-for` тоже требует уникальности).

### `computed`: сколько задач осталось

```js
// вычисляем количество невыполненных задач
const left = computed(() => todos.filter((t) => !t.isCompleted).length);
```

- **`computed(() => ...)`** — вычисляемое свойство, производное от `todos`: в нём остаются элементы, у которых `isCompleted === false`, и берётся их количество.
- **Реактивность автоматическая:** выражение читает `todos` и каждый `t.isCompleted`, поэтому Vue отслеживает эти зависимости. Когда `toggleTodo` меняет `item.isCompleted`, `left` пересчитывается сам — вручную обновлять его не нужно.
- **Кэширование:** пока `todos` не менялся, повторные обращения к `left` (например, несколько раз в шаблоне) не запускают `filter` заново — в отличие от вызова метода в шаблоне.
- **Использование:** в `<script setup>` — `left.value` (например, для условий/логики), в шаблоне — `{{ left }}` (ref разворачивается автоматически).
- **Важно про `todos`:** на слайдах показан непосредственный вызов `todos.filter(...)`. Если `todos` объявлен как `ref([])`, в скрипте нужно `todos.value.filter(...)`; если `reactive([])` — `todos.filter(...)` без `.value`. В шаблоне в обоих случаях — просто `todos`.
- **Зачем не `methods`:** метод в шаблоне вызывался бы при каждом ререндере, а `computed` кэширует результат до изменения зависимостей и обновляет только связанные места в шаблоне.

### `computed`: фильтрация списка (`filteredTodos`)

```js
const filteredTodos = computed(() => {
  switch (filter.value) {
    case "all":
      return todos;
    case "active":
      return todos.filter((t) => !t.isCompleted);
    case "completed":
      return todos.filter((t) => t.isCompleted);
  }
});
```

- **`filter.value`** — текущий фильтр (ref со значениями `'all'`, `'active'`, `'completed'`); его меняет компонент `TodoFilter`.
- **`filteredTodos`** — вычисляемый список для отображения: в шаблоне `v-for="item in filteredTodos"` вместо `todos`.
- **Зависимости `computed`:** `filter.value`, массив `todos` и у каждого элемента `t.isCompleted`. Изменился фильтр или отметка о выполнении — `filteredTodos` пересчитается сам.
- **`case "all": return todos`** — возвращается **тот же массив** (не копия); так что для фильтра «все» это ссылка на исходный `todos`.
- **`filter` внутри `computed`** — метод массива `Array.prototype.filter`, который возвращает **новый** массив подходящих элементов и не мутирует исходный `todos`.
- **Обработка «неизвестного» фильтра:** в `switch` нет `default` — при неожиданном значении `filter.value` функция вернёт `undefined`, и список останется пустым (Vue выдаст предупреждение). Надёжнее добавить:

```js
default:
  return todos;
```

- **Кэширование:** повторный рендер с тем же фильтром и теми же данными не запускает `filter` заново — берётся кэш `computed`.
- **Если `todos` — `ref`:** в скрипте нужно обращаться через `.value` — `todos.value.filter(...)` и `return todos.value`; на слайде `todos` используется напрямую — как `reactive`-массив.

### `computed` vs `watch`: в чём отличие

| | `computed` | `watch` |
|---|---|---|
| **Назначение** | вычислить **производное значение** из реактивных данных | выполнить **побочный эффект** при изменении данных |
| **Что возвращает** | `ref` со значением (`left.value`) | ничего полезного (функцию остановки наблюдения) |
| **Кэширование** | да: пересчитывается только при изменении зависимостей | нет: колбэк вызывается на каждое срабатывание |
| **Зависимости** | собираются автоматически из тела геттера | указываются явно: `ref`, геттер, `reactive`, массив источников |
| **Момент выполнения** | лениво — при чтении значения (в шаблоне/скрипте) | после изменения (по умолчанию `flush: 'pre'` — до обновления DOM; `post` — после) |
| **Аргументы колбэка** | — | `(newValue, oldValue)` |
| **Опции** | `get` / `set` (записываемый `computed`) | `immediate`, `deep`, `flush`, `once` |
| **Побочные эффекты** | не место: геттер должен быть «чистым» | основная задача |
| **`async`** | не для этого | можно (с отменой через `onCleanup`) |
| **Когда использовать** | «зависит от» → значение для шаблона/логики | «реагировать на»: запрос, `localStorage`, лог, таймер |

```js
import { computed, watch } from 'vue'

// computed: данные → значение
const left = computed(() => todos.filter((t) => !t.isCompleted).length)

// watch: значение изменилось → делаем что-то вовне
watch(left, (newCount, oldCount) => {
  document.title = `Осталось задач: ${newCount}`
})
```

- **Правило выбора:** нужен **результат**, который используется в шаблоне или в другой логике — `computed`; нужно **что-то сделать** при изменении — `watch`.
- **`computed` — декларативный:** «`left` — это столько-то невыполненных задач», Vue сам знает, когда пересчитать. Не мутирует состояние, легко тестируется.
- **`watch` — императивный:** «когда `todos` изменится, сохрани их в `localStorage`». Колбэк может менять внешний мир и другое реактивное состояние — именно поэтому это не `computed`.
- **`watch` по `computed`:** частый паттерн — сначала `computed` считает значение, потом `watch` на него реагирует (как в примере выше).
- **Глубокое наблюдение:** `watch(todos, ..., { deep: true })` нужен, чтобы отслеживать мутации вложенных свойств объекта/массива; `computed` при этом сам отслеживает всё, что прочитал в геттере.
- **`watchEffect`:** разновидность `watch`, которая сразу запускается и сама собирает зависимости из тела (как `computed`), но для побочных эффектов и без `oldValue`:

```js
watchEffect(() => {
  localStorage.setItem('todos', JSON.stringify(todos))
})
```

- **Не используйте `watch` там, где хватит `computed`:** дублирование состояния в `ref` + `watch` легко рассинхронизировать, а `computed` всегда актуален.

### Полный поток данных

1. Пользователь кликает по чекбоксу в `TodoItem`.
2. Нативный `input` → `$emit('toggle', item.id)` → родитель ловит `@toggle="toggleTodo"`.
3. Родитель в `toggleTodo` находит todo по id и меняет `isCompleted`.
4. Обновлённый prop `item` приходит обратно вниз → `:checked` отражает новое состояние.

То есть данные идут вниз через `props` (`:checked`), а события — вверх через `emit` (`@toggle`); ребёнок ничего не мутирует сам.

> Второй `<input>` в разметке (`id="edit-todo-input"`) — поле редактирования todo; `label` с `for` и классом `visually-hidden` скрыт визуально и оставлен для доступности. С событиями он напрямую не связан.

## События Vue не всплывают!

> **События Vue не всплывают!**

- Слушать можно события **только непосредственного ребёнка** — `@value-updated` у `GrandParent` не поймает `emit` от `GrandChild`, если между ними есть `Parent`.
- **Для «всплытия» событий нужно их опять же испускать с помощью `emit`** — промежуточный компонент должен объявить своё событие и пробросить его дальше:

```vue
<!-- Parent.vue -->
<script setup>
const emit = defineEmits(['value-updated'])

function onValueUpdated(value) {
  emit('value-updated', value) // пробрасываем событие ребёнка наверх
}
</script>

<template>
  <Child @value-updated="onValueUpdated" />
</template>
```

- **Это очень неудобно**, поэтому используется **паттерн общей шины** либо **глобальный стор (Vuex или Pinia)**:
  - **общая шина (event bus)** — отдельный объект/`mitt`, через который любые компоненты публикуют и слушают события;
  - **глобальный стор** — `Pinia` (современная замена `Vuex`): общее состояние хранится в сторе, и компоненты на любом уровне читают его напрямую, без цепочки `emit`.

| Способ | Кто слушает | Когда использовать |
|---|---|---|
| `emit` + `@событие` | только непосредственный родитель | связь «ребёнок → родитель» |
| Проброс `emit` через промежуточные компоненты | цепочка родителей | 1–2 уровня вложенности |
| Event bus | любые компоненты | редкие глобальные события (уведомления) |
| Pinia / Vuex | любые компоненты | общее состояние приложения |

## Нюансы

- **Событие без объявления.** `defineEmits()` можно вызвать без аргументов (как на слайде) — но объявленные события документируют контракт компонента и отключают проваливание слушателей как обычных DOM-атрибутов.
- **Необъявленный слушатель проваливается на корень:** если родитель повесил `@click` на компонент, а `click` не объявлен в `defineEmits`, он станет DOM-слушателем корневого элемента.
- **v-model** — частный случай события: `defineEmits(['update:modelValue'])` → `@update:modelValue` в родителе (сахар `v-model`).
- **Props всё ещё read-only:** ребёнок не мутирует prop, а сообщает событием «пользователь изменил значение» — родитель обновляет источник истины.
- **Options API:** `emits: ['value-updated']` и `this.$emit('value-updated', ...)`.

## Связанные темы

- **L4 → [Взаимодействие компонентов: мотивация](06-interaction-motivation.md)** — зачем нужны props и события.
- **L4 → [Props](07-props.md)** — противоположное направление потока данных.
- **L3 → [`v-on`](../L3/04-v-on.md)** — подписка на события, `$event`.

### Полезные ссылки

- Component Events: <https://vuejs.org/guide/components/events.html>
- `defineEmits`: <https://vuejs.org/api/sfc-script-setup.html#defineprops-defineemits>
