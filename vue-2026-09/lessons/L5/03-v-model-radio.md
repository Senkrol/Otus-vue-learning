# `v-model` и radio

## Кратко

Радиокнопки объединяются атрибутом `v-model`, и значение модели равно значению включённой радиокнопки (или начальному значению).

## Пример со слайда

```vue
<template>
  <div>
    <p>Are you agree? {{ agree }}</p>
    <label><input type="radio" value="yes" v-model="agree"> Yes</label>
    <label><input type="radio" value="no" v-model="agree"> No</label>
  </div>
</template>

<script setup>
const agree = ref('no')
</script>
```

## Разбор

- **Общая модель объединяет группу** — все `radio` привязаны к одному `agree`, поэтому выбрать можно только один вариант.
- **`value` радиокнопки** — именно это значение записывается в модель при выборе (`'yes'` или `'no'`).
- **Начальное значение `ref('no')`** — сразу включает радиокнопку с `value="no"`, а `<p>` показывает `Are you agree? no`.
- **`value` можно привязать динамически** — `:value="option.id"`, тогда в модель попадёт не строка, а любое значение (число, объект и т. д.).

## Связанные темы

- [`v-model`: типичное использование](./01-v-model-typical-usage.md)
- [`v-model` и checkbox](./02-v-model-checkbox.md)

### Полезные ссылки

- Radio: <https://vuejs.org/guide/essentials/forms.html#radio>
