# С композируемой логикой

## Кратко
**Composition API** был создан именно с учётом необходимости **композиции логики**.

Логику можно описать **изолированно от любого компонента**, а затем независимо добавить в один или сразу в несколько компонентов. Такая обособленная от компонентов логика называется **custom hook** (в терминах Vue — *composable*).

Именование: почти всегда начинается с **`use`** — `useRouter`, `useStore`, `useCounter`, `useFetch`.

## Пример composable
```js
// composables/useCounter.js
import { ref, computed } from 'vue';

export function useCounter(initial = 0, step = 1) {
  const count = ref(initial);
  const doubled = computed(() => count.value * 2);

  const increment = () => (count.value += step);
  const decrement = () => (count.value -= step);
  const reset = () => (count.value = initial);

  return { count, doubled, increment, decrement, reset };
}
```

Использование в любом компоненте — одной строкой:
```vue
<script setup>
import { useCounter } from '@/composables/useCounter';

const { count, doubled, increment } = useCounter(10, 5);
</script>

<template>
  <p>{{ count }} → {{ doubled }}</p>
  <button @click="increment">+5</button>
</template>
```

## Композиция из нескольких хуков
Хуки можно **вызывать друг из друга** — так собирается сложное поведение из простых кусков:

```js
// composables/useSearch.js
import { ref, watch } from 'vue';
import { useDebounce } from './useDebounce';
import { useFetch } from './useFetch';

export function useSearch(query) {
  const text = ref(query);
  const debounced = useDebounce(text, 300);
  const { data, loading } = useFetch(() => `/api/search?q=${debounced.value}`);
  return { text, data, loading };
}
```

```vue
<script setup>
// один компонент — поиск
const { text, data } = useSearch('');
</script>
```

Тот же `useFetch` переиспользуется в 10 других компонентах — **одна реализация, ноль копипасты**.

## Что даёт композируемая логика
| Было (Options API / миксины) | Стало (composables) |
|---|---|
| логика размазана по `data` / `methods` / `computed` | логика собрана в одной функции |
| миксины «магически» подмешивают поля — конфликты имён | явный импорт и явные имена |
| непонятно, откуда взялось поле | видно: пришло из `useCounter()` |
| жёсткая привязка к компоненту | работает вне компонента (в т. ч. в тестах) |
| переиспользование = наследование/миксин | переиспользование = вызов функции |

## Правила написания хука
1. **Имя с `use`** — `useUser`, `useTheme`.
2. **Возвращать `ref`/`reactive`**, а не «сырые» значения — иначе реактивность потеряется у потребителя.
3. **Не зависеть от конкретного компонента** — никаких обращений к «своему» шаблону; всё нужное приходится передавать аргументами.
4. **Не быть «свалкой»** — один хук = одна тема.
5. **Возвращать объект** (легко добавлять новые поля), а не массив позиций.
6. **Побочные эффекты — с очисткой**: `onUnmounted`, `AbortController` для запросов.
7. Использовать `toRefs` / `toValue` при передаче `props` внутрь хука.

## Пример с побочным эффектом и очисткой
```js
// composables/useEventListener.js
import { onMounted, onUnmounted } from 'vue';

export function useEventListener(target, event, handler) {
  onMounted(() => target.addEventListener(event, handler));
  onUnmounted(() => target.removeEventListener(event, handler));
}
```

```js
// composables/useUsers.js
import { ref } from 'vue';

export function useUsers() {
  const users = ref([]);
  const loading = ref(false);

  const load = async () => {
    loading.value = true;
    try {
      const res = await fetch('/api/users');
      users.value = await res.json();
    } finally {
      loading.value = false;
    }
  };

  return { users, loading, load };
}
```

## Нюансы
- Хук **вызывается только внутри `setup`** (или внутри другого хука), синхронично — иначе `onMounted`/`watch` не привяжутся к компоненту.
- Жизненный цикл хука = **жизненный цикл компонента**: вызвали в `setup` — умер вместе с компонентом.
- Хук **не** предназначен для глобального разделяемого состояния — для этого Pinia/`provide` (иначе у каждого компонента будет свой экземпляр).
- Деструктуризация возвращаемых `ref`'ов безопасна (это ref-объекты), а вот деструктуризация `reactive`-объекта — потеряет реактивность.
- Готовые хуки: `useRouter`, `useRoute` (vue-router), `useStore` (Pinia), `useI18n` (vue-i18n), `useIntersectionObserver` (VueUse). Экосистема **VueUse** — большой набор готовых composables.

---

## Практика урока: `useCounter`

### 1. Сам хук — `src/composables/useCounter.js`
```js
import { ref } from 'vue';

export function useCounter() {
  const count = ref(2);

  function inc() {
    count.value += 1;
  }

  return { count, inc };
}
```

Разбор по строкам:

| Строка | Что делает |
|--------|-----------|
| `import { ref } from 'vue'` | берём фабрику реактивного значения |
| `export function useCounter()` | обычная функция с префиксом `use` — это и есть **composable / custom hook** |
| `const count = ref(2)` | **локальное реактивное состояние**: `count` — объект-ref со значением `2` |
| `function inc()` | бизнес-логика: изменение состояния |
| `count.value += 1` | у `ref` значение лежит в `.value` — только так изменение станет реактивным |
| `return { count, inc }` | наружу отдаём **объект**: и состояние, и способ его менять |

Главное: `ref` объявлен **внутри** функции, поэтому каждый вызов `useCounter()` создаёт **свой независимый** счётчик. Это не глобальное состояние, а «кусок поведения», который можно выдать любому компоненту.

### 2. Использование — `src/components/Counter.vue`
```vue
<template>
  <h1 @click="inc">{{ count }}</h1>
</template>

<script setup>
import { useCounter } from './useCounter';

const { count, inc } = useCounter();
</script>
```

Разбор:

| Строка | Что делает |
|--------|-----------|
| `import { useCounter } from './useCounter'` | подключаем хук как обычную функцию |
| `const { count, inc } = useCounter()` | вызываем и **деструктурируем** результат |
| `{{ count }}` | в шаблоне `ref` разворачивается автоматически — `.value` писать не нужно |
| `@click="inc"` | `inc` из хука стал обычным обработчиком события |

В `<script setup>` `count` и `inc` объявлены на верхнем уровне — значит они **сами** доступны в шаблоне, без `return` и без `data()`/`methods`.

### Что тут произошло по сути
```
useCounter.js (логика)  ──import──▶  Counter.vue (представление)
        │                                   │
     ref + inc                    шаблон: {{ count }} / @click="inc"
```

Компонент **не знает**, как устроен счётчик, а хук **не знает**, как он выглядит. Логику можно подключить во второй, третий, десятый компонент — или покрыть тестом без монтирования Vue-компонента.

### Терминология
- Во Vue такая функция называется **composable** (композируемая функция).
- В общем смысле это и есть **custom hook** — «свой хук»: функция, которая инкапсулирует переиспользуемую логику и возвращает реактивные значения.
- Префикс **`use`** — соглашение, а не требование языка: он сразу сообщает читателю «это хук», помогает линтерам и автодополнению, отделяет хуки от утилит (`formatDate`, `calcTotal`).
- Разница с React-хуками: во Vue хук — обычная функция без правил порядка вызовов, но вызывать её нужно **внутри `setup`** синхронно.

### Частые ошибки на этом примере
- ❌ `return { count: count.value, inc }` — вернётся `2`, реактивность потеряется.
- ❌ `function inc() { count++ }` — забыли `.value`, значение не изменится.
- ❌ `const count = useCounter().count` для «общего» счётчика — нет, это снова **свой** экземпляр.
- ❌ деструктуризация внутри хука от `reactive()`-объекта — теряет реактивность (используйте `toRefs`).
- ⚠️ Нужен **один общий** счётчик на всё приложение? Хук не подходит — выносите `ref` за пределы функции (module-level singleton) или используйте Pinia.

---

## «Приватные» функции внутри хука

Хук — обычная функция, и **видимость наружу определяется только тем, что попало в `return`**. Всё остальное — объявленное внутри тела `useCounter` — становится **внутренней (приватной) реализацией**: снаружи до неё просто не добраться.

### Пример
```js
// composables/useCounter.js
import { ref, computed } from 'vue';

export function useCounter(initial = 0, max = 10) {
  const count = ref(initial);

  // 🔒 приватно: не возвращаем наружу
  function clamp(value) {
    return Math.min(Math.max(value, 0), max);
  }

  // 🔒 приватно: служебное логирование
  function log(action) {
    console.log(`[counter] ${action} → ${count.value}`);
  }

  // 🌍 публичный API — использует приватные функции
  function inc() {
    count.value = clamp(count.value + 1);
    log('inc');
  }

  function dec() {
    count.value = clamp(count.value - 1);
    log('dec');
  }

  return { count, inc, dec }; // clamp и log НЕ отдаём
}
```

Проверка в компоненте / консоли:
```js
const counter = useCounter();
counter.inc();          // ✅ работает
counter.clamp(99);      // ❌ TypeError: counter.clamp is not a function
counter.log('hack');    // ❌ undefined
```

Это не «protected» и не языковая приватность — это **замыкание**: `inc` и `dec` держат ссылки на `clamp`/`log`, поэтому те живут, пока живёт хук, но снаружи недоступны.

### Зачем так делать
| Причина | Что даёт |
|---------|----------|
| **Инкапсуляция** | внутренние детали можно менять, не ломая потребителей хука |
| **Чистый API** | наружу отдаём только осмысленные действия, а не служебные утилиты |
| **Защита инвариантов** | состояние нельзя изменить в обход логики (`clamp` держит границы 0…max) |
| **Меньше поверхности для багов** | снаружи нельзя «дёрнуть» вспомогательную функцию не в тот момент |
| **Читаемость** | по `return` сразу видно публичный контракт хука |

### Что может быть приватным
- **хелперы-преобразователи** (`clamp`, `format`, `normalize`);
- **валидация** входных параметров;
- **логирование / метрики**;
- **функции запроса** внутренних эндпоинтов, если наружу нужен только агрегированный результат;
- **обработчики подписок** (`watch`, `addEventListener`), которые не нужно уметь вызывать снаружи.

### Нюансы
- Приватная функция **видит** состояние хука по замыканию — это её главная ценность по сравнению с обычной утилитой в отдельном модуле.
- Она **не видна** шаблону: в `<template>` доступно только то, что вернул хук (или объявлено в `<script setup>`).
- Если функцию понадобилось использовать в другом месте — это сигнал: либо **верните** её осознанно (сделав частью публичного API), либо вынесите в отдельный модуль `utils`.
- Приватные функции **не тестируются напрямую** — и это нормально: тестируем поведение через публичный API, а не реализацию.
- Не путать с приватностью на уровне модуля (`function helper() {}` **вне** `useCounter`) — такая функция тоже недоступна снаружи, но **не имеет доступа** к `count` конкретного экземпляра, потому что живёт в общем для всех вызовов скоупе.
- Для «настоящих» приватных полей объектов в JS есть `#field`, но в хуках это редко нужно: замыкание уже даёт нужный уровень изоляции.
