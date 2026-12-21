# `ref()` или `reactive()`?

## Кратко

Обе функции создают **поток реактивности**, но рассчитаны на разные случаи:

| | `ref()` | `reactive()` |
|---|---|---|
| От какого значения работает | от **любого** типа: примитивы, массивы, объекты | **только** от массива или объекта (включая `Map` / `Set`) |
| Чтение и запись в `<script>` | через `.value` | напрямую: `state.key`, `arr[0]` |
| Чтение и запись в шаблоне | `.value` не нужен — ref разворачивается сам | напрямую |
| Замена значения целиком | `count.value = 1` — остаётся реактивным | `state = {...}` — реактивность теряется |
| Деструктуризация | безопасна: передаются сами ref-объекты | теряет реактивность у примитивов (нужен `toRefs`) |

Главное правило из документации Vue: **`ref()` — основной инструмент**, `reactive()` — для случаев, когда удобно держать группу полей одним объектом.

---

## `ref()` — реактивность от любого значения

```js
import { ref } from 'vue';

const count = ref(0);            // примитив
const user = ref({ name: 'Ann' }); // объект
const list = ref(['a', 'b']);     // массив

count.value += 1;          // чтение и запись — только через .value
user.value.name = 'Bob';   // объект внутри ref тоже реактивен
list.value.push('c');
```

`ref` создаёт объект-обёртку с геттером и сеттером `value`. Поэтому в `<script>` без `.value` вы работаете не со значением, а с самой обёрткой.

В шаблоне Vue **разворачивает ref автоматически**:

```vue
<script setup>
import { ref } from 'vue';

const count = ref(0);
</script>

<template>
  <p>{{ count }}</p>          <!-- не count.value -->
  <button @click="count++">+1</button>
</template>
```

### Что важно знать про `ref`

- **Работает с любым типом.** Для примитива `ref` хранит его внутри `_value`, для объекта — оборачивает объект в `reactive`.
- **Замена значения сохраняет реактивность.** `user.value = { name: 'Bob' }` — новый объект тоже станет реактивным, потому что запись идёт через сеттер `value`.
- **Глубокая реактивность.** Вложенные объекты и массивы внутри `ref` тоже отслеживаются.
- **В шаблоне автоматически разворачивается только верхний уровень.** Вложенный ref (в массиве или обычном объекте) остаётся ref-объектом в выражениях:

```js
const items = ref([ref(1), ref(2)]);
```

```vue
<template>
  {{ items[0] }}            <!-- 1: интерполяция умеет разворачивать ref -->
  {{ items[0] + 1 }}        <!-- ❌ "[object Object]1" -->
  {{ items[0].value + 1 }}  <!-- ✅ 2 -->
</template>
```

### Когда выбирать `ref`

- примитивы: числа, строки, булевы значения;
- любое состояние по умолчанию — это самый предсказуемый вариант;
- состояние, которое нужно **целиком заменить** (ответ API, выбранный пользователь);
- когда нужно вернуть наружу из composable несколько независимых значений.

---

## `reactive()` — реактивность только от объекта или массива

```js
import { reactive } from 'vue';

const state = reactive({
  count: 0,
  user: { name: 'Ann' },
});

state.count += 1;          // без .value
state.user.name = 'Bob';

const list = reactive(['a', 'b']);
list.push('c');            // list[0] тоже доступен напрямую
```

`reactive` возвращает **Proxy** над исходным объектом: чтение свойств отслеживается, запись — уведомляет зависимости (см. [L1 → Proxies](../L1/reactivity/04-proxies.md)).

### Ограничения `reactive`

1. **Не работает с примитивами.**

```js
const count = reactive(0); // ❌ warning: value cannot be made reactive: 0
count++;                   // обычная переменная, шаблон не обновится
```

2. **Деструктуризация теряет реактивность.**

```js
const state = reactive({ count: 0 });
let { count } = state;   // ❌ скопировали число 0
count++;                 // state.count не изменился
```

Для деструктуризации есть `toRefs`:

```js
import { toRefs } from 'vue';

const { count } = toRefs(state); // ✅ count — ref, связанный с state.count
count.value++;
```

3. **Замена объекта целиком рвёт связь с прокси.**

```js
let state = reactive({ count: 0 });
state = { count: 1 };     // ❌ теперь это обычный объект
state.count++;            // реактивности больше нет
```

Если нужно обновить состояние — мутируйте существующий объект:

```js
Object.assign(state, { count: 1 }); // ✅
```

4. **Одна и та же ссылка — один и тот же прокси.** Повторный `reactive(obj)` вернёт уже созданный Proxy (кэш в `WeakMap`), а не новую обёртку.

### Когда выбирать `reactive`

- несколько связанных полей, которые логично передавать одним объектом;
- состояние формы, настройки, объект с вложенной структурой;
- когда удобнее обращаться к полям напрямую, без `.value`;
- когда объект не нужно заменять целиком, а только мутировать.

---

## Сравнение на одном примере

```js
import { ref, reactive } from 'vue';

// ref: одна «коробка» на каждое значение
const count = ref(0);
const user = ref({ name: 'Ann' });

count.value++;
user.value.name = 'Bob';

// reactive: одна «коробка» на группу полей
const form = reactive({
  email: '',
  agree: false,
});

form.email = 'ann@example.com';
form.agree = true;
```

В шаблоне оба варианта выглядят одинаково:

```vue
<template>
  <p>{{ count }}</p>
  <p>{{ user.name }}</p>
  <input v-model="form.email" />
</template>
```

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| `reactive(0)` | warning, значение не реактивно | `ref(0)` |
| `const { count } = reactive({ count: 0 })` | теряется реактивность примитива | `toRefs(state)` |
| `state = { ... }` для `reactive` | переменная указывает на обычный объект | `Object.assign(state, ...)` или `ref` |
| `count++` для `ref` в `<script>` | инкремент самой обёртки, не значения | `count.value++` |
| `{{ count.value }}` в шаблоне | лишнее `.value` для верхнеуровневого ref | `{{ count }}` |
| `items[0] + 1` для вложенного ref | конкатенация строк: `"[object Object]1"` | `items[0].value + 1` |

---

## Что происходит под капотом

- **`ref`** — объект с `get value()` / `set value()`. Геттер собирает зависимости, сеттер уведомляет подписчиков. Если внутрь положить объект, он будет обёрнут в `reactive`.
- **`reactive`** — `Proxy` с ловушками `get` / `set` / `deleteProperty` и т. д. Vue хранит соответствие «исходный объект → прокси» в `WeakMap`, чтобы не оборачивать один объект дважды.

```text
ref:
  count.value++  →  set value()  →  trigger  →  перерендер зависимых мест

reactive:
  state.count++  →  set-ловушка Proxy  →  trigger  →  перерендер зависимых мест
```

Подробнее о прокси и сборке зависимостей — в [L2 → Система реактивности](../L2/05-reactivity.md) и [L1 → Proxies](../L1/reactivity/04-proxies.md).

---

## Мини-практика

Компонент, в котором есть и `ref`, и `reactive`:

```vue
<script setup>
import { ref, reactive } from 'vue';

const count = ref(0);
const form = reactive({ name: '', agree: false });

function reset() {
  count.value = 0;
  Object.assign(form, { name: '', agree: false });
}
</script>

<template>
  <p>Счётчик: {{ count }}</p>
  <button @click="count++">+1</button>

  <p>Имя: {{ form.name }}</p>
  <input v-model="form.name" />
  <label>
    <input v-model="form.agree" type="checkbox" />
    Согласен
  </label>

  <button @click="reset">Сбросить</button>
</template>
```

Проверь себя:

1. Почему `count++` в шаблоне работает без `.value`, а в `<script>` — нет?
2. Почему `Object.assign(form, ...)`, а не `form = { ... }`?
3. Что сломается, если заменить `const count = ref(0)` на `const count = reactive(0)`?
4. Как достать `name` из `form` в отдельную переменную, не потеряв реактивность?

---

## Ссылки

- Vue.js — Reactivity Fundamentals: <https://vuejs.org/guide/essentials/reactivity-fundamentals.html>
- Vue.js API — `ref()`: <https://vuejs.org/api/reactivity-core.html#ref>
- Vue.js API — `reactive()`: <https://vuejs.org/api/reactivity-core.html#reactive>
- Vue.js API — `toRefs()`: <https://vuejs.org/api/reactivity-utilities.html#torefs>
