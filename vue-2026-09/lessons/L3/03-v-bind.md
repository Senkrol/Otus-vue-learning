# `v-bind`

## Кратко

`v-bind` связывает **атрибут или свойство DOM-элемента** (а у компонента — **prop**) с выражением из `<script>`.

```vue
<a v-bind:href="url">Ссылка</a>
<img :src="imageSrc" :alt="title" />
```

Сокращённая запись — двоеточие:

```vue
<a :href="url">Ссылка</a>
```

Важно: интерполяция `{{ }}` **внутри атрибутов не работает**. Вместо неё всегда `v-bind` / `:`.

```vue
<!-- ❌ в атрибут попадёт литерал "{{ url }}" -->
<a href="{{ url }}">Ссылка</a>

<!-- ✅ -->
<a :href="url">Ссылка</a>
```

---

## Обычные атрибуты

```vue
<script setup>
import { ref } from 'vue';

const url = ref('https://vuejs.org');
const imageSrc = ref('/logo.png');
const title = ref('Логотип');
</script>

<template>
  <a :href="url" :title="title">Vue.js</a>
  <img :src="imageSrc" :alt="title" />
</template>
```

### `null` и `undefined`

Если значение `null` или `undefined`, атрибут **не выводится**:

```vue
<span :title="null">Без title</span>
```

```html
<span>Без title</span>
```

### Boolean-атрибуты

Для `disabled`, `checked`, `selected`, `hidden` и подобных важна не строка, а **наличие атрибута**:

```vue
<button :disabled="isDisabled">Отправить</button>
```

- `isDisabled = false` → атрибут убирается, кнопка активна;
- `isDisabled = true` → атрибут появляется, кнопка заблокирована.

Типичная ошибка — статический `disabled="false"`: строка `"false"` не пустая, поэтому атрибут присутствует и кнопка **остаётся заблокированной**.

```vue
<button disabled="false">Всё равно disabled</button> <!-- ❌ -->
```

Не все атрибуты boolean. Например, `aria-*` — строковые, поэтому `:aria-hidden="false"` выведет `aria-hidden="false"`:

```vue
<span :aria-hidden="false">Видимый для скринридера</span>
```

### Атрибут или свойство?

Vue сам решает, что выставить: DOM-свойство или HTML-атрибут. Для большинства случаев это неважно, но иногда поведение отличается:

- `:value` у `<input>` меняет **свойство** `value` (то, что видно в поле);
- `:value.attr` меняет **атрибут** (только начальное значение).

Если нужно форсировать поведение, есть модификаторы `.prop` и `.attr` (см. ниже).

---

## `class` и `style`

У `class` и `style` есть расширенный синтаксис: строки, объекты и массивы.

### `:class`

```vue
<script setup>
import { ref } from 'vue';

const isActive = ref(true);
const hasError = ref(false);
const activeClass = 'active';
const errorClass = 'text-danger';
</script>

<template>
  <!-- объект: ключ — класс, значение — условие -->
  <p :class="{ active: isActive, 'text-danger': hasError }">Текст</p>

  <!-- массив -->
  <p :class="[activeClass, hasError ? errorClass : '']">Текст</p>

  <!-- строка -->
  <p :class="isActive ? 'active' : ''">Текст</p>
</template>
```

Статический `class` **не перезаписывается**, а объединяется с динамическим:

```vue
<p class="card" :class="{ active: isActive }">Текст</p>
```

```html
<p class="card active">Текст</p>
```

Ключи объектов с дефисом берутся в кавычки: `{ 'text-danger': hasError }`.

### `:style`

```vue
<script setup>
import { ref } from 'vue';

const activeColor = ref('red');
const fontSize = ref(16);
const themeColor = ref('#42b883');
</script>

<template>
  <!-- объект: camelCase-свойства -->
  <p :style="{ color: activeColor, fontSize: fontSize + 'px' }">Текст</p>

  <!-- kebab-case-ключ — в кавычках -->
  <p :style="{ 'font-size': fontSize + 'px' }">Текст</p>

  <!-- CSS-переменная -->
  <p :style="{ '--theme-color': themeColor }">Текст</p>

  <!-- массив: применяется по порядку, побеждает последний -->
  <p :style="[{ color: 'red' }, { color: activeColor }]">Текст</p>
</template>
```

- Vue автоматически добавляет вендорные префиксы, где это нужно.
- Статический `style` и динамический `:style` тоже объединяются; при конфликте побеждает динамический.
- CSS-переменные (`--theme-color`) поддерживаются.

---

## `v-bind` без аргумента — объект целиком

Если передать объект без имени атрибута, Vue разложит его ключи на атрибуты:

```vue
<script setup>
import { reactive } from 'vue';

const attrs = reactive({
  id: 'main',
  title: 'Заголовок',
  'data-role': 'content',
});
</script>

<template>
  <div v-bind="attrs"></div>
</template>
```

```html
<div id="main" title="Заголовок" data-role="content"></div>
```

Порядок важен: **более позднее связывание перезаписывает более раннее**.

```vue
<div v-bind="{ id: 'spread' }" id="static"></div>   <!-- id="static" -->
<div id="static" v-bind="{ id: 'spread' }"></div>   <!-- id="spread" -->
```

`class` и `style` при этом объединяются, а не перезаписываются:

```vue
<div class="base" v-bind="{ class: 'extra' }"></div>
```

```html
<div class="base extra"></div>
```

---

## `v-bind` на компонентах

У компонента `v-bind` передаёт **props**:

```vue
<UserCard v-bind="user" />
```

Если `user = { name: 'Ann', age: 20 }`, это эквивалентно:

```vue
<UserCard :name="user.name" :age="user.age" />
```

- Ключи, совпадающие с объявленными props, становятся props.
- Остальные попадают в `$attrs` и по умолчанию «проваливаются» на корневой элемент компонента.
- Если у компонента `inheritAttrs: false`, атрибуты можно раздать вручную:

```vue
<script setup>
defineOptions({ inheritAttrs: false });
</script>

<template>
  <input v-bind="$attrs" />
</template>
```

---

## Динамические аргументы

Имя атрибута можно вычислить:

```vue
<script setup>
import { ref } from 'vue';

const attrName = ref('title');
const value = ref('Подсказка');
</script>

<template>
  <div :[attrName]="value"></div>
</template>
```

```html
<div title="Подсказка"></div>
```

Ограничения:

- имя должно быть строкой (или `null`, чтобы убрать связывание);
- в выражении нельзя использовать пробелы и кавычки: `:[foo + bar]` — ошибка компиляции;
- в in-DOM шаблонах браузер приводит имена атрибутов к нижнему регистру, поэтому используйте kebab-case.

Сложное имя лучше считать через `computed`:

```js
const attrName = computed(() => (isMobile.value ? 'data-mobile' : 'data-desktop'));
```

---

## Сокращение «имя совпадает с переменной» (Vue 3.4+)

Если имя атрибута совпадает с именем переменной, можно писать только двоеточие и имя:

```vue
<script setup>
import { ref } from 'vue';

const id = ref('main');
</script>

<template>
  <div :id></div>
</template>
```

Это эквивалент:

```vue
<div :id="id"></div>
```

Работает только со **статическим** именем аргумента — `:[key]` так сокращать нельзя.

---

## Модификаторы

| Модификатор | Что делает | Пример |
|---|---|---|
| `.prop` | форсирует DOM-свойство | `:value.prop="text"` |
| `.attr` | форсирует HTML-атрибут | `:value.attr="text"` |
| `.camel` | переводит kebab-case в camelCase | `:view-box.camel="box"` |

`.camel` полезен для SVG-атрибутов вроде `viewBox`:

```vue
<svg :view-box.camel="box"></svg>
```

Компилятор превращает это в `viewBox`.

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| `href="{{ url }}"` | в атрибут попадает литерал `{{ url }}` | `:href="url"` |
| `href="url"` без `:` | строка `"url"`, а не значение переменной | `:href="url"` |
| `disabled="false"` | атрибут присутствует, элемент disabled | `:disabled="isDisabled"` |
| `:disabled="'false'"` | непустая строка — истинное значение для boolean-атрибута | `:disabled="false"` |
| `:[foo + bar]="value"` | ошибка компиляции: пробелы в динамическом аргументе | `computed` + `:[name]` |
| `:class="{ text-danger: hasError }"` | ключ с дефисом без кавычек | `:class="{ 'text-danger': hasError }"` |
| `v-bind="obj"` после одиночного атрибута | объект перезаписывает его | поставить `v-bind` раньше |

---

## Что происходит под капотом

Компилятор превращает `v-bind` в объект свойств:

```vue
<a :href="url" :title="title">Ссылка</a>
```

```js
_createElementVNode('a', { href: url, title }, 'Ссылка');
```

Дальше runtime:

- решает, выставить **свойство** (`el.href = url`) или **атрибут** (`setAttribute`);
- для `class` и `style` нормализует и объединяет значения;
- `null` / `undefined` убирают атрибут;
- boolean-атрибуты выводит по наличию, а не по строке.

Проверка через SSR на Vue 3.5:

```text
:disabled="false"      →  <button>x</button>
:disabled="true"       →  <button disabled>x</button>
:aria-hidden="false"   →  <span aria-hidden="false">x</span>
:title="null"          →  <span>x</span>
class="base" + :class  →  class="base extra"
```

---

## Мини-практика

```vue
<script setup>
import { reactive, ref } from 'vue';

const url = ref('https://vuejs.org');
const isActive = ref(true);
const hasError = ref(false);
const fontSize = ref(16);
const themeColor = ref('#42b883');

const attrs = reactive({
  id: 'card',
  'data-role': 'content',
});
</script>

<template>
  <a
    :href="url"
    :class="{ active: isActive, 'text-danger': hasError }"
    :style="{ '--link-color': themeColor }"
  >
    Vue.js
  </a>

  <p :style="{ fontSize: fontSize + 'px' }">Размер {{ fontSize }}px</p>

  <button :disabled="!isActive">Кнопка</button>

  <div v-bind="attrs">Блок с динамическими атрибутами</div>
</template>
```

Проверь себя:

1. Почему `href="{{ url }}"` не работает?
2. Чем `disabled="false"` отличается от `:disabled="false"`?
3. Что выведет `:aria-hidden="false"`?
4. Как объединить статический и динамический `class`?
5. Когда `v-bind="obj"` перезапишет одиночный атрибут?

---

## Ссылки

- Vue.js — Attribute Bindings: <https://vuejs.org/guide/essentials/template-syntax.html#attribute-bindings>
- Vue.js — Class and Style Bindings: <https://vuejs.org/guide/essentials/class-and-style.html>
- Vue.js API — `v-bind`: <https://vuejs.org/api/built-in-directives.html#v-bind>
- Vue.js — Fallthrough Attributes: <https://vuejs.org/guide/components/attrs.html>
- Предыдущая тема: [L3 → `v-show` и `v-if`](02-v-if-v-show.md)
- Шаблоны и директивы: [L2 → Система шаблонов](../L2/04-template-system.md)
