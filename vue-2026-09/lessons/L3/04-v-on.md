# `v-on`

## Кратко

`v-on` подписывает элемент на событие и вызывает обработчик.

```vue
<button v-on:click="increment">+1</button>
```

Сокращённая запись — `@`:

```vue
<button @click="increment">+1</button>
```

В обработчик можно передать:

- **ссылку на метод** — `@click="increment"`;
- **inline-выражение** — `@click="count++"`;
- **вызов с аргументами** — `@click="say('hi')"`.

```vue
<script setup>
import { ref } from 'vue';

const count = ref(0);
const increment = () => count.value++;
const say = (text) => console.log(text);
</script>

<template>
  <button @click="increment">+1</button>
  <button @click="count++">+1 inline</button>
  <button @click="say('hi')">Say hi</button>
</template>
```

### Метод или вызов

```vue
<button @click="increment">Метод</button>
<button @click="increment()">Вызов</button>
```

Оба варианта срабатывают **по клику**, а не при рендере. Разница:

- `@click="increment"` — Vue передаст первым аргументом объект события;
- `@click="increment()"` — вызов без аргументов; событие доступно через `$event`.

```vue
<button @click="say('hi', $event)">Say hi</button>
```

```js
function say(text, event) {
  console.log(text, event.type);
}
```

---

## Модификаторы событий

Модификаторы пишутся через точку и могут объединяться в цепочку:

```vue
<form @submit.prevent="save">
  <a @click.stop.prevent="go">Ссылка</a>
  <button @click.once="submitOnce">Один раз</button>
</form>
```

| Модификатор | Что делает |
|---|---|
| `.stop` | `event.stopPropagation()` — останавливает всплытие |
| `.prevent` | `event.preventDefault()` — отменяет действие по умолчанию |
| `.self` | обработчик срабатывает, только если `event.target === event.currentTarget` |
| `.capture` | слушатель на фазе перехвата |
| `.once` | обработчик срабатывает не более одного раза |
| `.passive` | слушатель с `{ passive: true }` — оптимизация для `scroll` / `touch` |

### Порядок модификаторов важен

```vue
<a @click.prevent.self="foo">…</a>
<a @click.self.prevent="bar">…</a>
```

- `prevent.self` — сначала отменяет действие по умолчанию, потом проверяет `self`;
- `self.prevent` — сначала проверяет `self`, и только для самого элемента отменяет действие.

Поэтому `.prevent.self` может отменить переход по ссылке даже при клике на дочерний элемент.

### `.passive` и `.prevent`

`.passive` сообщает браузеру, что обработчик не будет вызывать `preventDefault()`. Если повесить `.passive.prevent`, `preventDefault()` будет проигнорирован. Не комбинируйте их без необходимости.

---

## Клавиатурные модификаторы

```vue
<input @keyup.enter="submit" />
<input @keyup.esc="cancel" />
<input @keyup.page-down="nextPage" />
```

Основные алиасы:

| Модификатор | Клавиша |
|---|---|
| `.enter` | Enter |
| `.tab` | Tab |
| `.delete` | Delete и Backspace |
| `.esc` | Escape |
| `.space` | Пробел |
| `.up` / `.down` / `.left` / `.right` | Стрелки |

Любое валидное значение `KeyboardEvent.key` можно использовать как модификатор, переводя его в kebab-case:

```vue
<input @keyup.page-down="nextPage" />
```

Можно комбинировать:

```vue
<input @keyup.ctrl.enter="submit" />
```

Без клавиатурного модификатора `@keyup` срабатывает на **любую** клавишу.

---

## Системные и мышиные модификаторы

Системные клавиши:

```vue
<button @click.ctrl="save">Ctrl + клик</button>
<button @click.ctrl.exact="save">Только Ctrl</button>
<button @click.exact="save">Без модификаторов</button>
```

| Модификатор | Проверка |
|---|---|
| `.ctrl` | `event.ctrlKey` |
| `.alt` | `event.altKey` |
| `.shift` | `event.shiftKey` |
| `.meta` | `event.metaKey` (Cmd на macOS, Win на Windows) |
| `.exact` | не нажаты другие системные клавиши |

Кнопки мыши:

```vue
<button @click.left="onLeft">ЛКМ</button>
<button @click.middle="onMiddle">СКМ</button>
<button @contextmenu.prevent="onRight">ПКМ</button>
```

Для `click` модификатор `.right` компилятор превращает в `contextmenu`:

```vue
<button @click.right="onRight">ПКМ</button>
```

---

## `v-on` без аргумента — объект слушателей

Если обработчиков несколько, их можно передать объектом:

```vue
<script setup>
const onClick = () => console.log('click');
const onEnter = () => console.log('mouseenter');
</script>

<template>
  <button v-on="{ click: onClick, mouseenter: onEnter }">Наведи и кликни</button>
</template>
```

Это эквивалент:

```vue
<button @click="onClick" @mouseenter="onEnter">Наведи и кликни</button>
```

Модификаторы в объектном синтаксисе не пишутся — для них используйте обычную запись `@click.stop`.

---

## Динамические имена событий

Имя события можно вычислить:

```vue
<script setup>
import { ref } from 'vue';

const eventName = ref('click');
const handler = () => console.log('сработало');
</script>

<template>
  <button @[eventName]="handler">Кнопка</button>
</template>
```

Ограничения те же, что у динамических аргументов `v-bind`:

- имя должно быть строкой;
- нельзя использовать пробелы и кавычки в выражении;
- в in-DOM шаблонах браузер приводит имена к нижнему регистру.

---

## `v-on` на компонентах

На компоненте `v-on` слушает **пользовательские события**, которые компонент испускает через `emit`.

```vue
<!-- ChildButton.vue -->
<script setup>
const emit = defineEmits(['click', 'change']);

function handleClick() {
  emit('click');
  emit('change', 42);
}
</script>

<template>
  <button @click="handleClick">Кнопка</button>
</template>
```

```vue
<!-- Parent.vue -->
<template>
  <ChildButton @click="onClick" @change="onChange" />
</template>
```

### Важные нюансы

- **`.native` в Vue 3 удалён.** Нативные слушатели на компоненте больше не помечаются отдельно.
- Если событие **не объявлено** в `emits`, слушатель попадает в `$attrs` и по умолчанию проваливается на корневой элемент компонента.
- Если событие **объявлено** в `emits`, слушатель считается компонентным событием и на корневой DOM-элемент не попадает — компонент должен сам вызвать `emit`.
- Если у компонента несколько корневых узлов (fragment), автоматическое проваливание слушателей не работает: Vue предупредит, а слушатель нужно раздать вручную через `$attrs`.
- Имена событий в шаблоне принято писать в kebab-case: `emit('some-event')` → `@some-event`.

### `v-model` на компоненте

В Vue 3 `v-model` — это сахар над событием `update:modelValue`:

```vue
<MyInput v-model="name" />
```

примерно эквивалентно:

```vue
<MyInput :model-value="name" @update:model-value="name = $event" />
```

В `<script setup>` компонента это можно описать через `defineModel()` (Vue 3.4+).

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| `@click="increment()"` и нужен `event` | обработчик вызван без аргумента | `@click="increment($event)"` или `@click="increment"` |
| `@click="increment"` и нужен вызов с аргументом | event передаётся первым аргументом | `@click="increment(step)"` |
| `.passive.prevent` | `preventDefault()` игнорируется | убрать `.passive` или `.prevent` |
| `.native` на компоненте | в Vue 3 модификатор не нужен и не работает как раньше | объявить `emits` или использовать проваливание атрибутов |
| `@keyup` без модификатора | срабатывает на любую клавишу | `@keyup.enter` и т. п. |
| `@click.right` ожидают `click` | компилируется в `contextmenu` | использовать `@contextmenu` или `@mousedown.right` |
| Слушатель на компоненте с fragment-корнем | не проваливается автоматически | `inheritAttrs: false` + `v-bind="$attrs"` |

---

## Что происходит под капотом

Компилятор превращает `@click` в проп `onClick`:

```vue
<button @click="increment">+1</button>
```

```js
_createElementVNode('button', { onClick: increment }, '+1');
```

Модификаторы оборачивают обработчик:

```js
// @submit.prevent
onSubmit: withModifiers(save, ['prevent'])

// @keyup.enter
onKeyup: withKeys(submit, ['enter'])
```

- `withModifiers` проверяет системные клавиши, кнопку мыши, `self`, вызывает `stopPropagation` / `preventDefault`.
- `withKeys` сравнивает `event.key` (в kebab-case) с модификатором.
- `.once`, `.capture`, `.passive` передаются как опции `addEventListener`.

---

## Мини-практика

```vue
<script setup>
import { ref } from 'vue';

const count = ref(0);
const name = ref('');

function increment() {
  count.value++;
}

function submit() {
  console.log('submit', name.value);
}

function onKeydown(event) {
  console.log('key:', event.key);
}
</script>

<template>
  <button @click="increment">Счётчик: {{ count }}</button>

  <form @submit.prevent="submit">
    <input v-model="name" @keyup.enter="submit" @keydown="onKeydown" />
    <button type="submit">Отправить</button>
  </form>

  <button @click.once="count = 0">Сбросить один раз</button>
</template>
```

Проверь себя:

1. Чем `@click="increment"` отличается от `@click="increment()"`?
2. Как получить объект события в inline-выражении?
3. Почему `.passive.prevent` не отменяет действие по умолчанию?
4. Чем `.prevent.self` отличается от `.self.prevent`?
5. Что произойдёт с `@click` на компоненте, если `click` объявлен в `emits`?

---

## Ссылки

- Vue.js — Event Handling: <https://vuejs.org/guide/essentials/event-handling.html>
- Vue.js API — `v-on`: <https://vuejs.org/api/built-in-directives.html#v-on>
- Vue.js — Component Events: <https://vuejs.org/guide/components/events.html>
- Предыдущая тема: [L3 → `v-bind`](03-v-bind.md)
- Шаблоны и директивы: [L2 → Система шаблонов](../L2/04-template-system.md)
