# `v-model` и select

## Кратко

`v-model` связывает выбранный пункт `<select>` с моделью: в модель попадает значение `value` выбранного `<option>`.

## Пример со слайда

```vue
<template>
  <div>Selected: {{ selected }}</div>
  <select v-model="selected">
    <option disabled value="">Please select one</option>
    <option value="1">A</option>
    <option value="2">B</option>
    <option value="3">C</option>
  </select>
</template>

<script setup>
const selected = ref('3')
</script>
```

## Разбор

- **`v-model="selected"`** — в модель записывается `value` выбранного пункта (`'1'`, `'2'`, `'3'`), а не его текст (`A`, `B`, `C`).
- **`const selected = ref('3')`** — начальное значение включает пункт `C`; `<div>` показывает `Selected: 3`.
- **`<option disabled value="">Please select one</option>`** — пустой отключённый пункт-подсказка: виден в списке, но выбрать его нельзя.

> Если начальное значение выражения `v-model` не соответствует ни одному из вариантов списка, элемент `<select>` будет отображаться в «невыбранном» состоянии. В iOS это приведёт к тому, что пользователь не сможет выбрать первый элемент, потому что iOS не сгенерирует событие `change` в этом случае. Поэтому рекомендуется предоставлять отключённый `disabled`-вариант выбора с пустым значением `value`, как показано в примере выше.

## `select multiple`

В случае использования **`select multiple`** значение в модели должно быть **массивом**. `disabled option` при этом не обязателен.

```vue
<template>
  <div>Selected: {{ selected }}</div>
  <select v-model="selected" multiple>
    <option disabled value="">Please select one</option>
    <option value="1">A</option>
    <option value="2">B</option>
    <option value="3">C</option>
  </select>
</template>

<script setup>
const selected = ref([])
</script>
```

### Разбор: `multiple`

- **`multiple`** — атрибут `<select>`, позволяющий выбрать несколько пунктов (Ctrl/Cmd + клик).
- **`const selected = ref([])`** — модель обязана быть массивом: в него попадают `value` всех выбранных пунктов (например, `['1', '3']`), а пустой массив — ничего не выбрано.
- **`disabled option` не обязателен** — в отличие от одиночного `select`, здесь подсказка-заглушка не нужна, можно оставить только варианты выбора.

## Создание выпадающего списка в цикле

```vue
<template>
  <select v-model="selected">
    <option v-for="option in options" :key="option.value" :value="option.value">
      {{ option.text }}
    </option>
  </select>

  <div>Selected: {{ selected }}</div>
</template>

<script setup>
const selected = ref('A')

const options = ref([
  { text: 'One', value: 'A' },
  { text: 'Two', value: 'B' },
  { text: 'Three', value: 'C' }
])
</script>
```

### Разбор: `v-for` для `<option>`

- **`v-for="option in options"`** — пункты списка строятся из массива объектов, а не пишутся вручную.
- **`:value="option.value"`** — в модель (`selected`) попадает именно `option.value` (`'A'`, `'B'`, `'C'`), а не текст.
- **`{{ option.text }}`** — то, что видит пользователь в выпадающем списке (`One`, `Two`, `Three`).
- **`:key="option.value"`** — уникальный ключ для каждого `<option>`, чтобы Vue правильно обновлял список.
- Начальное значение `ref('A')` совпадает с `value` первого пункта — он будет выбран сразу.

## Связанные темы

- [`v-model`: типичное использование](./01-v-model-typical-usage.md)
- [`v-model` и checkbox](./02-v-model-checkbox.md)
- [`v-model` и radio](./03-v-model-radio.md)

### Полезные ссылки

- Select: <https://vuejs.org/guide/essentials/forms.html#select>
