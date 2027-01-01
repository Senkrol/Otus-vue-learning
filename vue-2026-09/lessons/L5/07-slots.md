# Слоты (slots)

## Кратко

**Слот** — механизм, который позволяет родителю передать **разметку (контент)** внутрь дочернего компонента.

- В дочернем компоненте место вставки контента помечается тегом `<slot />`.
- Всё, что родитель написал между открывающим и закрывающим тегом компонента, попадёт в этот `<slot />`.
- Через **props** передают **данные**, через **слоты** — **разметку**.

```vue
<!-- Родитель -->
<AppCard>
  <p>Любой контент: теги, компоненты, текст</p>
</AppCard>
```

## Зачем нужны слоты

Компонент-«обёртка» (карточка, модальное окно, кнопка, блок с рамкой) задаёт **структуру и стили**, а **содержимое** определяет тот, кто его использует:

| | Props | Слоты |
|---|---|---|
| Что передаётся | данные (строки, числа, объекты) | разметка (HTML, другие компоненты) |
| Где задаётся | в атрибутах тега | между тегами компонента |
| Кто решает, как выглядит | дочерний компонент | родитель |
| Валидация | есть (типы, `required` и т. д.) | нет |

Один и тот же компонент с разным содержимым внутри слотов становится по-настоящему переиспользуемым.

## Слот по умолчанию (default slot)

Слот без имени называется **default** — это `<slot />` без атрибута `name`.

```vue
<!-- components/AppCard.vue -->
<template>
  <div class="card">
    <slot />
  </div>
</template>

<style scoped>
.card {
  padding: 16px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fff;
}
</style>
```

Использование:

```vue
<template>
  <AppCard>
    <h3>Беспроводные наушники</h3>
    <p>Отличный звук и до 20 часов работы.</p>
  </AppCard>
</template>

<script setup>
import AppCard from '@/components/AppCard.vue'
</script>
```

Всё, что между `<AppCard>` и `</AppCard>`, окажется внутри `<div class="card">` на месте `<slot />`.

## Содержимое по умолчанию (fallback)

Если родитель ничего не передал в слот, можно показать запасное содержимое — оно пишется прямо внутри `<slot>`:

```vue
<!-- components/MyInput.vue -->
<template>
  <label>
    <slot>Enter: </slot>
    <input />
  </label>
</template>
```

- `<MyInput />` → подпись будет «Enter: »;
- `<MyInput>Имя: </MyInput>` → подпись «Имя: ».

Именно такой слот использован в примере из темы [`v-model` на собственных компонентах](./06-v-model-custom-components.md).

## Именованные слоты (named slots)

Когда в компоненте нужно несколько мест для контента, слоты получают имена: `<slot name="header" />`, `<slot name="footer" />`. Слот без `name` остаётся слотом по умолчанию.

```vue
<!-- components/AppCard.vue -->
<template>
  <div class="card">
    <header class="card__header">
      <slot name="header" />
    </header>
    <div class="card__body">
      <slot />
    </div>
    <footer class="card__footer">
      <slot name="footer" />
    </footer>
  </div>
</template>
```

В родителе содержимое для конкретного слота передаётся через `<template>` с директивой `v-slot:имя` или её сокращением `#имя`:

```vue
<template>
  <AppCard>
    <template #header>
      <h2>Популярные товары</h2>
    </template>

    <p>Товары, которые чаще всего заказывают в этом месяце.</p>

    <template #footer>
      <a href="#">Смотреть все</a>
    </template>
  </AppCard>
</template>
```

- `<p>` без `<template>` попал в **слот по умолчанию**.
- `<template #header>` и `<template #footer>` — в именованные слоты.
- `#имя` — сокращение `v-slot:имя`; сокращение работает только с аргументом (именем слота).
- Порядок `<template>` в родителе не важен — содержимое разойдётся по своим местам в шаблоне дочернего компонента.

## Сокращение для `v-slot`: `#`

`v-slot:имя` можно сокращать до `#имя` — так шаблон со слотами становится компактнее:

```vue
<layout>
  <template #header><h1>Header</h1></template>
  <template #default>{{ content }}</template>
  <template #footer="slotProps">(C) {{ new Date().getFullYear() }}</template>
</layout>
```

### Разбор

| Полная запись | Сокращение | Что это |
|---|---|---|
| `v-slot:header` | `#header` | именованный слот `header` |
| `v-slot:default` | `#default` | слот по умолчанию |
| `v-slot:footer="slotProps"` | `#footer="slotProps"` | именованный слот `footer` со slot props |

- **`#header`** — в слот `header` компонента `Layout` уйдёт `<h1>Header</h1>`.
- **`#default`** — содержимое слота по умолчанию: `{{ content }}` берётся из данных родителя (область видимости родителя).
- **`#footer="slotProps"`** — именованный слот `footer` принимает slot props в переменную `slotProps` (в примере со слайда она не используется, а в разметке — `(C)` и текущий год).
- **Сокращение `#` работает только с именем слота**: `#header` — да, голый `#` без имени не допускается — для слота по умолчанию пишите `#default`.
- `#имя` — это ровно то же самое, что `v-slot:имя`; обе формы можно смешивать в одном шаблоне.

## Область видимости (scope)

- Всё в **родительском** шаблоне компилируется в области видимости **родительского** компонента.
- Всё в **дочернем** шаблоне компилируется в области видимости **дочернего** компонента.

Содержимое слота, которое родитель написал между тегами компонента, хоть и рендерится внутри дочернего компонента, остаётся шаблоном **родителя** и имеет доступ только к его данным:

```vue
<!-- Родитель -->
<AppCard>
  <p>{{ product.title }}</p> <!-- ✅ product из родительского компонента -->
  <p>{{ childSecret }}</p>    <!-- ❌ childSecret объявлен внутри AppCard — отсюда не виден -->
</AppCard>
```

```vue
<!-- components/AppCard.vue -->
<script setup>
const childSecret = 'внутреннее состояние AppCard'
</script>

<template>
  <div class="card">
    <slot />
  </div>
</template>
```

- **Родитель не видит данные ребёнка** — даже если его разметка вставлена в дочерний компонент.
- **Ребёнок не видит данные родителя** — если они не переданы через props.
- Внутри содержимого слота доступны переменные родителя и его функции-обработчики событий, но не переменные дочернего компонента.
- Единственный «разрешённый» канал изнутри наружу — **slot props**: дочерний компонент явно отдаёт данные в слот через `<slot :item="product" />`, и родитель получает их в `#default="{ item }"`. Об этом — следующий раздел.

## Слоты с параметрами (scoped slots)

Бывает, что дочерний компонент должен не просто принять разметку, а **передать в неё свои данные** (например, элемент списка). Для этого у `<slot>` можно указать props — **slot props**:

```vue
<!-- components/ProductList.vue -->
<template>
  <div class="list">
    <slot v-for="product in products" :key="product.id" :item="product" />
  </div>
</template>

<script setup>
defineProps({
  products: { type: Array, required: true },
})
</script>
```

В родителе эти props получают через деструктуризацию в `#имя="{ ... }"`:

```vue
<template>
  <ProductList :products="products">
    <template #default="{ item }">
      <article class="product">
        <strong>{{ item.title }}</strong>
        <span>{{ item.price }} ₽</span>
      </article>
    </template>
  </ProductList>
</template>
```

- **`<slot ... :item="product" />`** — дочерний компонент передаёт текущий товар как slot prop `item`.
- **`<template #default="{ item }">`** — родитель решает, как отрисовать `item`: разметка его, данные — из компонента.
- Именованный scoped-слот работает так же: `<slot name="product" :item="product" />` → `<template #product="{ item }">`.
- Такой подход часто называют **renderless / «компонент без разметки»**: логика и данные внутри компонента, а отображение полностью на стороне родителя.

### Как получить slot props

Всё, что перечислено в атрибутах `<slot>`, попадает в родителя одним объектом. Его можно принять целиком или сразу деструктурировать:

```vue
<!-- Весь объект slot props -->
<template #default="slotProps">
  <strong>{{ slotProps.item.title }}</strong>
</template>

<!-- Деструктуризация: то же самое, но короче -->
<template #default="{ item }">
  <strong>{{ item.title }}</strong>
</template>

<!-- Переименование и значение по умолчанию — обычный JS-синтаксис -->
<template #default="{ item: product, index = 0 }">
  <strong>{{ index + 1 }}. {{ product.title }}</strong>
</template>
```

- Имя переменной-объекта (`slotProps`) придумывает родитель — это не зарезервированное имя.
- Внутри `#default="{ ... }"` работает обычная деструктуризация параметров функции: переименование (`item: product`), значения по умолчанию (`index = 0`), rest (`...rest`).

### Пример со слайда: `<profile>` и `slotProps`

```vue
<!-- profile component -->
<template>
  <div>
    <slot :profile="profile">{{ profile.user.name }}</slot>
  </div>
</template>
```

```vue
<!-- Parent -->
<profile>
  <template v-slot:default="slotProps">{{ slotProps.user.email }}</template>
</profile>
```

### Разбор

- **`profile`** — переменная компонента (в примере со слайда не показан его `<script setup>`, где она объявлена), например объект вида `{ user: { name: 'Анна', email: 'anna@example.com' } }`.
- **`<slot :profile="profile">`** — дочерний компонент передаёт в слот объект `profile` как slot prop. Родитель получает его под именем `slotProps` и обращается к вложенному полю: `slotProps.user.email` (вся цепочка — через полученный объект, а не напрямую `profile.user.email`).
- **`{{ profile.user.name }}`** внутри `<slot>` — это запасное содержимое, которое рендерится, если родитель ничего не передал. Оно живёт в шаблоне **дочернего** компонента, поэтому использует его переменную `profile` напрямую.
- **`v-slot:default="slotProps"`** — полная форма записи (сокращение — `#default="slotProps"`), `slotProps` — имя переменной, которое придумывает родитель.
- **Почему «с ограниченной областью видимости»** — `slotProps` существуют только внутри содержимого этого слота: в остальной части родительского шаблона к ним не обратиться.

Схема со слайда:

```text
Родитель ────────── email (опционально) ──────────► Ребёнок ──────────► Слот
    ▲                                                                    │
    └────────────────────────── slotProps ───────────────────────────────┘
```

- **Родитель → Ребёнок**: данные идут вниз как обычно — через props (на схеме «email», передавать необязательно).
- **Ребёнок → Слот**: ребёнок рендерит `<slot>` и прикладывает к нему свои данные (`:profile="profile"`).
- **Слот → Родитель**: содержимое слота всё равно компилируется в области видимости родителя, и через `slotProps` ребёнок отдаёт ему данные обратно.

### Несколько slot props

Дочерний компонент может передать в слот сколько угодно данных — каждое становится отдельным slot prop:

```vue
<!-- components/ProductList.vue -->
<template>
  <ul class="list">
    <li v-for="(product, index) in products" :key="product.id">
      <slot
        :item="product"
        :index="index"
        :selected="product.id === selectedId"
      />
    </li>
  </ul>
</template>

<script setup>
defineProps({
  products: { type: Array, required: true },
  selectedId: { type: Number, default: null },
})
</script>
```

```vue
<!-- Родитель -->
<ProductList :products="products" :selected-id="activeId">
  <template #default="{ item, index, selected }">
    <article :class="{ 'is-selected': selected }">
      {{ index + 1 }}. {{ item.title }}
    </article>
  </template>
</ProductList>
```

- Имена slot props (`item`, `index`, `selected`) задаёт **дочерний** компонент — родитель обязан использовать те же имена.
- Slot props реактивны: когда данные ребёнка меняются (например, `selectedId`), содержимое слота перерисовывается с новыми значениями.
- Если разметке данные ребёнка не нужны — slot props не объявляют, достаточно обычного `<slot />`.

### Именованные scoped-слоты

Scoped-слот может быть именованным — это сочетание двух возможностей:

```vue
<!-- components/ProductList.vue -->
<template>
  <ul class="list">
    <li v-for="product in products" :key="product.id">
      <slot name="product" :item="product" />
    </li>
  </ul>
</template>
```

```vue
<!-- Родитель -->
<ProductList :products="products">
  <template #product="{ item }">
    <ProductCard :product="item" />
  </template>
</ProductList>
```

### `v-slot` прямо на теге компонента

Для **слота по умолчанию** `v-slot` можно повесить прямо на компонент, без `<template>`:

```vue
<ProductList :products="products" v-slot="{ item }">
  <ProductCard :product="item" />
</ProductList>
```

- Это сокращение для `<template #default="{ item }">`.
- Для именованных слотов такой формы нет — там только `<template #имя="{ ... }">`.
- Смешивать нельзя: если используется `v-slot` на компоненте, другие слоты через `<template>` в этом же компоненте не задаются.

### Slot props: направление данных

| Механизм | Направление |
|---|---|
| Props | родитель → ребёнок |
| События (`emit`) | ребёнок → родитель |
| Slot props | ребёнок → **разметка родителя** внутри слота |

Slot props — это способ **вывернуть управление**: данные и логика остаются в дочернем компоненте (он знает, какие элементы в списке, какой из них выбран), а родитель решает, **как** их отрисовать. Через обычные props так не получится: родитель не может «заглянуть» внутрь цикла ребёнка без slot props.

### Пример: компонент-список без своей разметки

```vue
<!-- components/DataList.vue -->
<template>
  <ul class="data-list">
    <li v-for="(item, index) in items" :key="item.id ?? index">
      <slot :item="item" :index="index" />
    </li>
  </ul>
</template>

<script setup>
defineProps({
  items: { type: Array, required: true },
})
</script>
```

```vue
<!-- Использование: один и тот же компонент для товаров и для пользователей -->
<DataList :items="products">
  <template #default="{ item }">
    <ProductCard :product="item" />
  </template>
</DataList>

<DataList :items="users">
  <template #default="{ item, index }">
    <span>{{ index + 1 }}. {{ item.name }}</span>
  </template>
</DataList>
```

`DataList` ничего не знает о товарах и пользователях: он только перебирает массив и отдаёт элемент в слот. Всё отображение — на стороне родителя.

## Проверка наличия содержимого слота

Иногда обёртку вокруг слота нужно показать только если слот заполнен. В `<script setup>` для этого есть `useSlots()`:

```vue
<script setup>
import { useSlots } from 'vue'

const slots = useSlots()
</script>

<template>
  <div class="card">
    <header v-if="slots.header" class="card__header">
      <slot name="header" />
    </header>
    <slot />
  </div>
</template>
```

## Как слоты связаны с проектом

В текущем приложении компоненты (`ProductCard`, `AppHeader`, `AppFooter`) наполняются через props. Слоты пригодятся, когда нужен переиспользуемый контейнер: например, `AppCard` с `#header`, `#default` и `#footer` вокруг карточки товара, или кнопка с иконкой.

## Связанные темы

- [События (custom events)](../L4/09-events.md) — второй способ связи ребёнка с родителем.
- [Props](../L4/07-props.md) — передача данных через атрибуты.
- [`v-model` на собственных компонентах](./06-v-model-custom-components.md) — пример `<slot>Enter: </slot>`.

### Полезные ссылки

- Slots: <https://vuejs.org/guide/components/slots.html>
- Scoped Slots: <https://vuejs.org/guide/components/slots.html#scoped-slots>
