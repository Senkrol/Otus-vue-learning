# `v-model` на собственных компонентах

## Кратко

`v-model` работает не только на нативных элементах формы, но и на собственных компонентах. Под капотом `<MyInput v-model="text" />` — это prop `modelValue` и событие `update:modelValue`.

- **До Vue 3.4** — объявляем prop и событие вручную: `defineProps(['modelValue'])` + `defineEmits(['update:modelValue'])`.
- **С Vue 3.4+** — проще: макрос `defineModel()`, который сам объявляет prop и событие и возвращает `ref`.

## Пример со слайда

```vue
<script setup>
// До Vue 3.4
const props = defineProps(['modelValue'])
const emit = defineEmits(['update:modelValue'])
// либо проще с Vue 3.4+
const model = defineModel()
</script>

<template>
  <input
    :value="props.modelValue"
    @input="emit('update:modelValue', $event.target.value)"
  />
</template>
```

## Разбор

- **`modelValue`** — имя prop по умолчанию, через который родитель передаёт значение в компонент.
- **`update:modelValue`** — событие, которым ребёнок сообщает родителю о новом значении.
- **`:value="props.modelValue"` + `@input="emit('update:modelValue', $event.target.value)"`** — вручную собранная двунаправленная связь (как `v-model` на обычном `<input>`).
- **`defineModel()`** — макрос Vue 3.4+: сам объявляет и prop `modelValue`, и событие `update:modelValue`, и возвращает `ref`, который синхронизирован с родительским `v-model`. На слайде показаны оба варианта вместе для сравнения — в реальном компоненте выбирается один из них. С `defineModel()` шаблон упрощается:

```vue
<script setup>
const model = defineModel()
</script>

<template>
  <input v-model="model" />
</template>
```

## Использование в родителе

```vue
<template>
  <MyInput v-model="text" />
</template>

<script setup>
import { ref } from 'vue'
import MyInput from '@/components/MyInput.vue'

const text = ref('')
</script>
```

`<MyInput v-model="text" />` раскрывается в:

```vue
<MyInput
  :model-value="text"
  @update:model-value="(value) => text = value"
/>
```

## Именованный `v-model`

Если нужно несколько `v-model` на одном компоненте, используются аргументы:

```vue
<!-- Родитель -->
<UserForm v-model:first-name="first" v-model:last-name="last" />

<!-- Ребёнок -->
<script setup>
const firstName = defineModel('firstName')
const lastName = defineModel('lastName')
</script>
```

- `v-model:first-name` работает через prop `firstName` и событие `update:firstName`.
- Без `defineModel()` — `defineProps(['firstName'])` и `defineEmits(['update:firstName'])`.

## Несколько `v-model`, Vue 3.3-

До появления `defineModel()` несколько `v-model` на компоненте делались вручную: каждый именованный `v-model` — это отдельные prop и событие `update:*`.

```vue
<!-- Родитель -->
<UserName
  v-model:first-name="firstName"
  v-model:last-name="lastName"
/>
```

```vue
<!-- UserName.vue -->
<script setup>
defineProps(['firstName', 'lastName'])
defineEmits(['update:firstName', 'update:lastName'])
</script>

<template>
  <input
    type="text"
    :value="firstName"
    @input="$emit('update:firstName', $event.target.value)"
  />
  <input
    type="text"
    :value="lastName"
    @input="$emit('update:lastName', $event.target.value)"
  />
</template>
```

- **`v-model:first-name`** ↔ prop `firstName` + событие `update:firstName`.
- **`v-model:last-name`** ↔ prop `lastName` + событие `update:lastName`.
- В `defineProps` / `defineEmits` имена пишутся в camelCase (`firstName`, `update:firstName`), а в шаблоне — через kebab-case (`first-name`). Vue автоматически сопоставляет их.
- Каждое поле вручную связывает значение (`:value`) и отправляет новое событием `$emit('update:…', $event.target.value)` — то же, что раньше делалось для одного `v-model` через `modelValue`.
- В Vue 3.4+ этот же компонент можно записать короче: `defineModel('firstName')` и `defineModel('lastName')`.

## Несколько `v-model`, Vue 3.4+

С `defineModel()` всё проще: каждая модель объявляется одной строкой, а в шаблоне к ней применяется обычный `v-model`.

```vue
<script setup>
const firstName = defineModel('firstName')
const secondName = defineModel('secondtName')
</script>

<template>
  <input
    type="text" v-model="firstName"
  />
  <input
    type="text" v-model="secondName"
  />
</template>
```

- **`defineModel('firstName')`** — объявляет именованную модель: prop `firstName` и событие `update:firstName`, возвращает `ref` для работы в шаблоне.
- **`v-model="firstName"` на `<input>`** — обновляет ref, который автоматически синхронизируется с родителем.
- В родителе такой компонент используется так:

```vue
<UserName v-model:first-name="firstName" v-model:second-name="secondName" />
```

- **Опечатка на слайде**: во второй строке `defineModel('secondtName')` — лишняя буква `t`; правильно `defineModel('secondName')`, иначе имя prop/события не совпадёт с `v-model:second-name`.

## Модификаторы `v-model` на компоненте, Vue 3.3-

Если родитель применяет модификатор к `v-model` на компоненте (например, `v-model.capitalize="text"`), дочерний компонент получает в props объект `modelModifiers` с `true` для переданных модификаторов.

```vue
<script setup>
const props = defineProps({
  modelValue: String,
  modelModifiers: { default: () => ({}) }
})

const emit = defineEmits(['update:modelValue'])
</script>
```

### Разбор

- **`modelModifiers`** — prop, который Vue автоматически заполняет модификаторами из `v-model` родителя:

  ```vue
  <!-- Родитель -->
  <MyInput v-model.capitalize="text" />
  ```

  В дочернем компоненте `props.modelModifiers` будет равен `{ capitalize: true }`. Если модификаторов нет — `{}`.

- **`default: () => ({})`** — обязательно для объекта: без значения по умолчанию при `v-model` без модификаторов `modelModifiers` будет `undefined`, и обращение `props.modelModifiers.capitalize` упадёт с ошибкой.
- **Применение модификатора** — компонент сам решает, что делает модификатор, перед отправкой `update:modelValue`:

```vue
<script setup>
const props = defineProps({
  modelValue: String,
  modelModifiers: { default: () => ({}) }
})

const emit = defineEmits(['update:modelValue'])

function onInput(event) {
  let value = event.target.value
  if (props.modelModifiers.capitalize) {
    value = value.charAt(0).toUpperCase() + value.slice(1)
  }
  emit('update:modelValue', value)
}
</script>

<template>
  <input :value="props.modelValue" @input="onInput" />
</template>
```

- Для **именованной модели** prop называется `<имя>Modifiers`, например `titleModifiers` для `v-model:title.capitalize="title"`.
- В Vue 3.4+ `defineModel()` возвращает модификаторы вторым элементом кортежа: `const [model, modifiers] = defineModel()`.

## Модификаторы `v-model` на компоненте, Vue 3.4+

В Vue 3.4+ `defineModel()` возвращает кортеж: **модель и модификаторы**.

```vue
<MyComponent v-model.capitalize="myText" />

<script setup>
const [model, modifiers] = defineModel()

console.log(modifiers) // { capitalize: true }
</script>
```

### Разбор

- **`const [model, modifiers] = defineModel()`** — первый элемент кортежа — `ref` модели, второй — объект модификаторов из `v-model` родителя (`{ capitalize: true }`).
- **Модификаторы не применяются сами** — как и в Vue 3.3-, компонент решает, что с ними делать. Удобно делать это через опции `get`/`set` у `defineModel()`:

```vue
<script setup>
const [model, modifiers] = defineModel({
  set(value) {
    if (modifiers.capitalize) {
      return value.charAt(0).toUpperCase() + value.slice(1)
    }
    return value
  }
})
</script>

<template>
  <input v-model="model" />
</template>
```

- **`set(value)`** — вызывается при записи в `model` (например, из `v-model` на `<input>`), возвращаемое значение уходит в родителя. Здесь к нему и применяется `capitalize`.
- Для именованных моделей `defineModel('title')` модификаторы приходят из `v-model:title.capitalize`.

## Пример со слайда: несколько `v-model` на одном компоненте

### Родитель — `App.vue`

```vue
<script setup>
import { ref } from "vue";
import MyInput from "./MyInput.vue";

const text = ref("");
const count = ref(0);
</script>

<template>
  <h1 @click="text = 'updated'">v-model на кастомных компонентах</h1>

  <pre>text = {{ text }}</pre>

  <MyInput v-model="text" v-model:count="count" />
</template>
```

### Дочерний компонент — `MyInput.vue`

```vue
<script setup>
const text = defineModel();
const count = defineModel("count");

defineEmits(["set-text"]);

function clear() {
  
}
</script>

<template>
  <div>
    <label>
      <slot>Enter: </slot>
      <input v-model="text" />
    </label>
    <button @click="clear">X</button>
    <pre>length = {{ text.length }}, xCount = {{ count }}</pre>
  </div>
</template>
```

### Разбор

- **Несколько `v-model` на одном компоненте** — у `MyInput` одновременно двунаправленно связаны два разных значения:
  - `v-model="text"` ↔ `defineModel()` — модель по умолчанию: prop `modelValue`, событие `update:modelValue`;
  - `v-model:count="count"` ↔ `defineModel("count")` — именованная модель: prop `count`, событие `update:count`.
- **`const count = ref(0)` в родителе** — числовое реактивное состояние; `xCount = {{ count }}` в дочернем компоненте показывает его текущее значение.
- **`function clear()` и `<button @click="clear">X</button>`** — заготовка обработчика кнопки `X` (пока пустая функция): здесь предполагается сбрасывать обе модели — `text` и `count`.
- **`<input v-model="text" />`** — ввод в поле обновляет родительский `text` (это видно в `text = {{ text }}` в `App.vue`), а клик по `h1` меняет `text` у родителя и обновляет поле в компоненте.
- **`defineEmits(["set-text"])`** — объявлено собственное событие `set-text` (пока без вызова).
- **`<slot>Enter: </slot>`** — слот с запасным содержимым «Enter: », если родитель не передал своё.
- **`length = {{ text.length }}`** — длина текста, синхронизированного с родителем.

## Связанные темы

- **L4 → [Props](../L4/07-props.md)** — передача данных от родителя к ребёнку.
- **L4 → [События (custom events)](../L4/09-events.md)** — `defineEmits`, `emit` и слушатели в родителе.
- [`v-model`: типичное использование](./01-v-model-typical-usage.md)

### Полезные ссылки

- Component `v-model`: <https://vuejs.org/guide/components/v-model.html>
- `defineModel()`: <https://vuejs.org/api/sfc-script-setup.html#definemodel>
