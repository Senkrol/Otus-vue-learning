# `v-model` и checkbox

## Кратко

Для одиночного `<input type="checkbox">` `v-model` связывает **булево значение**: `check` будет либо `true`, либо `false`.

## Пример со слайда

```vue
<template>
  <div>
    <p>Check is {{ check }}</p>
    <label><input type="checkbox" v-model="check"> check me</label>
  </div>
</template>

<script setup>
const check = ref(false)
</script>
```

## Разбор

- **`const check = ref(false)`** — состояние чекбокса: булево `false` (не отмечен) или `true` (отмечен).
- **`v-model="check"`** — при переключении чекбокса `check` становится `true`/`false`, а при изменении `check` в коде переключается сам чекбокс.
- **`<p>Check is {{ check }}</p>`** — наглядно показывает текущее значение модели.
- Под капотом `v-model` у чекбокса работает с атрибутом `checked` и событием `@change` (см. [Атрибут `v-model`](./01-v-model-typical-usage.md#атрибут-v-model-что-используется-для-каждого-контрола)).
- `<label>` оборачивает `input` — клик по тексту «check me» тоже переключает чекбокс.

## Несколько чекбоксов на одну модель (массив значений)

Если добавить чекбоксам атрибуты `value` и привязать их все к одной модели, то в модель попадёт **массив значений `value` отмеченных чекбоксов**.

```vue
<template>
  <div>
    <p>Check is {{ check }}</p>
    <label><input type="checkbox" value="first" v-model="check"> first</label>
    <label><input type="checkbox" value="second" v-model="check"> second</label>
  </div>
</template>

<script setup>
const check = ref([])
</script>
```

### Разбор: массив значений

- **`const check = ref([])`** — модель должна быть **массивом**, иначе Vue не сможет собирать выбранные значения.
- **`value="first"` / `value="second"`** — именно эти значения попадают в массив при отметке чекбокса.
- Отмечен первый — `check` = `['first']`; отмечены оба — `['first', 'second']`; сняты все — `[]`.
- Вариант с одним чекбоксом и `ref(false)` даёт булево, а с `value` + `ref([])` — массив строк (значений `value`).

## `true-value` и `false-value`

Для чекбокса можно задать, какие значения записывать в модель в отмеченном и снятом состоянии:

- **`true-value`** — значение модели, если чекбокс **checked** (отмечен);
- **`false-value`** — значение модели, если чекбокс **не checked** (снят).

Соответственно, для динамического включения/выключения чекбокса нужно записывать эти значения в модель.

```vue
<template>
  <div>
    <label><input
      type="checkbox"
      true-value="first"
      false-value="not_first"
      v-model="first"> check me 1</label>
    <label><input
      type="checkbox"
      true-value="second"
      false-value="not_second"
      v-model="second"> check me 2</label>
  </div>
</template>

<script setup>
const first = ref('not_first')
const second = ref('second')
</script>
```

### Разбор: `true-value` / `false-value`

- **`v-model="first"`** — модель хранит не булево, а строки: `'first'` (отмечен) или `'not_first'` (снят).
- **`const first = ref('not_first')`** — начальное значение совпадает с `false-value`, поэтому первый чекбокс на старте снят.
- **`const second = ref('second')`** — совпадает с `true-value`, поэтому второй чекбокс на старте отмечен. Состояние чекбокса всегда определяется моделью.
- Вместо строк можно использовать и любые другие значения (`true-value="yes"`, `false-value="no"`, объекты и т. д.).

> Атрибуты `true-value` и `false-value` **не влияют** на атрибут `value` тега `input`, потому что браузеры пропускают невыбранные чекбоксы при отправке форм. Чтобы гарантированно отправлять одно из двух значений с формой (например, «да» или «нет»), используйте радиокнопки.

## Связанные темы

- [`v-model`: типичное использование](./01-v-model-typical-usage.md)

### Полезные ссылки

- Checkbox: <https://vuejs.org/guide/essentials/forms.html#checkbox>
