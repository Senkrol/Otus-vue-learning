# `v-for`

## Кратко

`v-for` рендерит список по массиву, объекту, числу или итерируемому значению.

```vue
<li v-for="item in items" :key="item.id">{{ item.name }}</li>
```

Вместо `in` можно писать `of` — разницы нет:

```vue
<li v-for="item of items" :key="item.id">{{ item.name }}</li>
```

---

## Синтаксис

### Массив

```vue
<!-- только элемент -->
<li v-for="item in items" :key="item.id">{{ item.name }}</li>

<!-- элемент + индекс -->
<li v-for="(item, index) in items" :key="item.id">
  {{ index + 1 }}. {{ item.name }}
</li>
```

### Объект

```vue
<li v-for="(value, key, index) in object" :key="key">
  {{ index }}. {{ key }}: {{ value }}
</li>
```

- `value` — значение свойства;
- `key` — имя свойства;
- `index` — порядковый номер.

Порядок соответствует `Object.keys(object)`: целочисленные ключи идут по возрастанию, остальные — в порядке добавления.

### Число

```vue
<span v-for="n in 10" :key="n">{{ n }}</span>
```

`n` принимает значения от **1** до 10. Число должно быть целым и неотрицательным; иначе в dev-режиме Vue предупредит, а список останется пустым.

### Строка

```vue
<span v-for="char in 'abc'" :key="char">{{ char }}</span>
```

Строка обходится по code units (посимвольно, но суррогатные пары вроде эмодзи могут разбиваться).

### `Map` и `Set`

`v-for` поддерживает любые итерируемые значения:

```vue
<!-- Map: итератор отдаёт пары [key, value] -->
<li v-for="([key, value]) in map" :key="key">{{ key }}: {{ value }}</li>

<!-- Set: итератор отдаёт значения -->
<li v-for="value in set" :key="value">{{ value }}</li>
```

### Деструктуризация

Прямо в `v-for` можно деструктурировать элемент:

```vue
<li v-for="{ id, name } in items" :key="id">{{ name }}</li>
<li v-for="({ id, name }, index) in items" :key="id">{{ index }}: {{ name }}</li>
```

---

## `:key`

`key` — специальный атрибут Vue, а не обычный HTML-атрибут и не prop компонента. Он помогает алгоритму diff понять, **какой элемент списка соответствует какому узлу DOM**.

```vue
<li v-for="item in items" :key="item.id">{{ item.name }}</li>
```

### Требования к ключу

- **уникальный** в пределах списка;
- **стабильный** — не меняется между рендерами для одного и того же элемента;
- обычно это `item.id` — строка или число.

Дубликаты ключей в dev-режиме дают предупреждение и приводят к непредсказуемому поведению.

### Почему не индекс

```vue
<!-- ❌ индекс как ключ -->
<li v-for="(item, index) in items" :key="index">
  <input v-model="item.name" />
</li>
```

Если список отсортировать, отфильтровать или вставить элемент в начало, индексы сместятся. Vue переиспользует DOM-узлы по индексам, и состояние (введённый текст, фокус, анимация) может «переехать» к другому элементу.

```vue
<!-- ✅ стабильный ключ -->
<li v-for="item in items" :key="item.id">
  <input v-model="item.name" />
</li>
```

Индекс допустим только для статического списка, который никогда не меняет порядок и состав.

---

## `v-for` на `<template>`

Если нужно отрендерить несколько элементов на один элемент массива, используйте `<template>`:

```vue
<dl>
  <template v-for="item in items" :key="item.id">
    <dt>{{ item.term }}</dt>
    <dd>{{ item.definition }}</dd>
  </template>
</dl>
```

`<template>` не создаёт лишний DOM-элемент, а `:key` ставится **на сам `<template>`**. Если поставить ключ на дочерний элемент, компилятор выдаст ошибку:

```text
<template v-for> key should be placed on the <template> tag.
```

---

## `v-for` на компонентах

```vue
<TodoItem
  v-for="item in items"
  :key="item.id"
  :item="item"
  @remove="remove(item.id)"
/>
```

- `:key` обязателен для стабильного переиспользования компонентов;
- остальные атрибуты передаются как props;
- обработчик внутри `v-for` может захватывать текущий `item` через замыкание.

---

## `v-for` и `v-if`

На одном элементе их сочетать нельзя: в Vue 3 **`v-if` вычисляется раньше `v-for`** и не видит переменную цикла.

```vue
<!-- ❌ item ещё не объявлен -->
<li v-for="item in items" v-if="item.visible" :key="item.id">
  {{ item.name }}
</li>
```

Правильные варианты:

```vue
<!-- ✅ v-if внутри template -->
<template v-for="item in items" :key="item.id">
  <li v-if="item.visible">{{ item.name }}</li>
</template>
```

```js
// ✅ или отфильтровать заранее
const visibleItems = computed(() => items.value.filter((item) => item.visible));
```

```vue
<li v-for="item in visibleItems" :key="item.id">{{ item.name }}</li>
```

Подробнее — в [L3 → `v-show` и `v-if`](02-v-if-v-show.md).

---

## Реактивность списков

Во Vue 3 массивы реактивны через `Proxy`, поэтому работают и мутации, и замена:

```js
const items = ref([]);

items.value.push({ id: 1, name: 'A' }); // ✅
items.value[0].name = 'B';              // ✅
items.value.splice(0, 1);               // ✅
items.value = [{ id: 2, name: 'C' }];   // ✅
```

Для `reactive`-массива:

```js
const items = reactive([]);

items.push({ id: 1 });    // ✅
items[0] = { id: 2 };     // ✅
items.length = 0;          // ✅
```

Но не перезаписывайте саму переменную:

```js
let items = reactive([]);
items = [{ id: 1 }];       // ❌ потеряли прокси
```

Если список нужно целиком заменять, удобнее `ref` (см. [L3 → `ref()` или `reactive()`](01-ref-vs-reactive.md)).

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| `:key="index"` при сортировке/фильтрации | состояние DOM переезжает к другому элементу | `:key="item.id"` |
| Дубликаты `key` | предупреждение и непредсказуемый diff | уникальный стабильный ключ |
| `v-for` + `v-if` на одном элементе | `v-if` не видит переменную цикла | `<template v-for>` или `computed`-фильтр |
| `:key` на дочернем элементе `<template v-for>` | ошибка компиляции | `:key` на `<template>` |
| `v-for="n in 0"` / отрицательное / нецелое число | `0` — пустой список; отрицательное или дробное — предупреждение | проверять диапазон |
| Перезапись `reactive`-массива | теряется реактивность | мутировать массив или использовать `ref` |
| Ожидание, что `key` придёт в props компонента | `key` — служебный атрибут | передавать отдельным prop |

---

## Что происходит под капотом

Компилятор превращает `v-for` в вызов `renderList`:

```vue
<li v-for="item in items" :key="item.id">{{ item.name }}</li>
```

```js
renderList(items, (item) => {
  return createElementVNode('li', { key: item.id }, item.name);
});
```

- С ключами фрагмент помечается как `KEYED_FRAGMENT`, и diff сопоставляет узлы по `key`.
- Без ключей — `UNKEYED_FRAGMENT`: Vue сопоставляет элементы по позиции.
- `renderList` поддерживает массивы, строки, числа, объекты и итерируемые значения.
- Для объектов используется `Object.keys`, для `Map` / `Set` — итератор.

---

## Мини-практика

```vue
<script setup>
import { computed, ref } from 'vue';

const query = ref('');
const items = ref([
  { id: 1, name: 'Vue', visible: true },
  { id: 2, name: 'React', visible: true },
  { id: 3, name: 'Angular', visible: false },
]);

const visibleItems = computed(() =>
  items.value.filter(
    (item) => item.visible && item.name.toLowerCase().includes(query.value.toLowerCase()),
  ),
);

function remove(id) {
  items.value = items.value.filter((item) => item.id !== id);
}
</script>

<template>
  <input v-model="query" placeholder="Поиск" />

  <ul>
    <li v-for="(item, index) in visibleItems" :key="item.id">
      {{ index + 1 }}. {{ item.name }}
      <button @click="remove(item.id)">Удалить</button>
    </li>
  </ul>

  <p v-if="visibleItems.length === 0">Ничего не найдено</p>
</template>
```

Проверь себя:

1. Чем `(item, index) in items` отличается от `(value, key, index) in object`?
2. Почему индекс — плохой ключ при сортировке?
3. Куда ставить `:key` при `v-for` на `<template>`?
4. Почему `v-if` и `v-for` нельзя вешать на один элемент?
5. Как отфильтровать список, не нарушая приоритет директив?

---

## Ссылки

- Vue.js — List Rendering: <https://vuejs.org/guide/essentials/list.html>
- Vue.js — `v-for` и `v-if`: <https://vuejs.org/guide/essentials/list.html#v-for-with-v-if>
- Vue.js API — `v-for`: <https://vuejs.org/api/built-in-directives.html#v-for>
- Предыдущая тема: [L3 → `v-html`](05-v-html.md)
- Шаблоны и директивы: [L2 → Система шаблонов](../L2/04-template-system.md)
