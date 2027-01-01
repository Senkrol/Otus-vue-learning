# Пользовательские директивы

## Кратко

**Пользовательская директива** — свой атрибут вида `v-имя`, который даёт прямой доступ к DOM-элементу и позволяет выполнять с ним операции на нужных стадиях жизненного цикла.

## Для чего?

- Для низкоуровневых операций с DOM (добавить атрибут, стиль, значение, контент и т. д.)
- Для мелких и часто повторяющихся действий

Классический пример — автоматическая фокусировка поля при появлении на странице (`v-focus`).

## Как создать?

### Глобально

```js
// Глобально
const app = createApp({})

// v-focus доступна для всех компонентов приложения
app.directive('focus', {
  mounted: (el) => el.focus()
})
```

- `app.directive('focus', {...})` регистрирует директиву для всего приложения.
- В имени регистрируется **без префикса `v-`** — в шаблоне она используется как `v-focus`.
- `mounted(el)` — хук, который вызывается, когда элемент вставлен в DOM. Параметр `el` — это сам DOM-элемент.

### Локально в `<script setup>`

```vue
<script setup>
// Локально
const vFocus = {
  mounted: (el) => el.focus()
}
</script>

<template>
  <input v-focus />
</template>
```

- В `<script setup>` директива должна называться **с префиксом `v` + заглавная буква**: переменная `vFocus` автоматически становится директивой `v-focus`.
- Такая директива доступна только в этом компоненте.
- В шаблоне всё так же пишется без имени переменной: `<input v-focus />`.

## Разбор примера `v-focus`

```vue
<script setup>
const vFocus = {
  mounted: (el) => el.focus()
}
</script>

<template>
  <input v-focus />
</template>
```

- При монтировании `<input>` в DOM вызывается `mounted`.
- `el.focus()` переводит фокус в поле ввода — пользователю не нужно кликать, чтобы начать печатать.
- Одна и та же директива `v-focus` переиспользуется на любом поле без дублирования кода — это и есть «мелкое и часто повторяющееся действие».

## Хуки lifecycle

Объект-определение директивы может предоставлять несколько функций-хуков — **все они необязательны**:

| Хук | Когда вызывается |
|---|---|
| `created` | Вызывается до применения атрибутов или слушателей событий связанного элемента. Полезен, когда директиве нужно повесить свои слушатели событий, которые должны сработать раньше обычных `v-on`-слушателей. |
| `beforeMount` | Вызывается, когда директива впервые привязана к элементу, до монтирования родительского компонента. |
| `mounted` | Вызывается, когда родительский компонент связанного элемента смонтирован. |
| `beforeUpdate` | Вызывается до обновления VNode содержащего компонента. |
| `updated` | Вызывается после обновления VNode содержащего компонента **и VNode его дочерних элементов**. |
| `beforeUnmount` | Вызывается до размонтирования родительского компонента связанного элемента. |
| `unmounted` | Вызывается один раз — когда директива отвязывается от элемента и родительский компонент размонтируется. |

> VNode подробнее разберём позже, когда будем говорить о render-функциях.

В каждый хук передаются аргументы: `el`, `binding`, `vnode` и `prevVNode` (подробнее — в Custom Directive API).

```js
const vHighlight = {
  created(el, binding) {},
  beforeMount(el, binding) {},
  mounted(el, binding) {},
  beforeUpdate(el, binding) {},
  updated(el, binding) {},
  beforeUnmount(el) {},
  unmounted(el) {},
}
```

- **`el`** — DOM-элемент, к которому привязана директива (то, с чем и работают операции из раздела «Для чего?»).
- **`binding`** — объект с данными о привязке: значение (`binding.value`, то, что передано в `v-имя="значение"`), аргумент (`binding.arg`), модификаторы (`binding.modifiers`).
- **`vnode` / `prevVNode`** — виртуальные узлы элемента до и после обновления.

## Сокращённая запись

Если директиве достаточно поведения на `mounted` и `updated`, вместо объекта с хуками можно передать одну функцию:

```js
app.directive('color', (el, binding) => {
  // вызывается для `mounted` и `updated`
  el.style.color = binding.value
})
```

- **Один параметр-функция вместо объекта** — Vue сам вызывает её на хуках `mounted` и `updated`.
- **`binding.value`** — значение, переданное в шаблоне: `<p v-color="'red'">` → `binding.value === 'red'`.
- `el.style.color = binding.value` — низкоуровневая операция с DOM (изменение стиля), ради которых директивы и создают.
- Если нужны остальные хуки (`created`, `beforeMount`, `beforeUpdate`, `beforeUnmount`, `unmounted`), используйте полную форму с объектом.

## Аргумент директивы (`binding.arg`)

У директивы можно указать **аргумент** через двоеточие — как у `v-bind`/`v-on`. Внутри хука он доступен в `binding.arg`:

```vue
v-css:color="color"
v-css:background-color="bgColor"
```

```js
app.directive('css', (el, binding) => {
  el.style[binding.arg] = binding.value
})
```

- **`v-css:color="color"`** → `binding.arg === 'color'`, `binding.value` — значение переменной `color` из компонента.
- **`v-css:background-color="bgColor"`** → `binding.arg === 'background-color'`, `binding.value` — значение `bgColor`.
- **`el.style[binding.arg] = binding.value`** — универсальная директива: какое CSS-свойство указано после двоеточия, такое и выставляется. `el.style['background-color'] = ...` работает в DOM так же, как `el.style.backgroundColor`.
- Так одна директива `v-css` заменяет отдельные директивы под каждое свойство.
- **Модификаторы** (`v-css:color.dark`) попадают в `binding.modifiers` — объект вида `{ dark: true }`.

## Пример со слайда: аргументы хуков на практике (`main.js`)

```js
import { createApp } from 'vue'
import App from './App.vue'

import '@/assets/main.css'

const app = createApp(App)

app.directive('red', (el, bindings, vnode, prevVNode) => {
  console.log(`el`, el)
  console.log(`bindings`, bindings)
  console.log(`vnode`, vnode)
  console.log(`prevVNode`, prevVNode)

  el.style.color = 'red'
})

app.mount('#app')
```

### Разбор

- **Директива `red`** зарегистрирована глобально в `main.js` — значит, `v-red` доступна во всех компонентах приложения.
- **Функциональная форма** — вместо объекта с хуками можно передать одну функцию. Такой shorthand Vue вызывает сам при `mounted` и `updated`. Хуки `created`, `beforeMount`, `beforeUpdate`, `beforeUnmount`, `unmounted` в этой форме недоступны — при необходимости нужен объект с хуками.
- **Аргументы функции** — те же, что получают хуки: `el`, `binding`, `vnode`, `prevVNode`. На скриншоте четвёртый параметр называется `bindings` (во множественном числе) — это лишь имя параметра; официально аргумент называется `binding`.
- **`console.log` только логирует** — директива `red` здесь нужна как учебная демонстрация: посмотреть в консоли, что на самом деле приходит в хук.
- **`el.style.color = 'red'`** — собственно действие директивы: элемент, к которому привязана `v-red`, получает красный цвет текста.
- **`app.mount('#app')`** — приложение монтируется после регистрации директивы.

Чтобы директива применилась, в шаблоне компонента нужна привязка с тем же именем, например:

```vue
<template>
  <div v-red>Элемент с директивой v-red</div>
</template>
```

## Пример со слайда: `v-scroll-show` (показ элемента при прокрутке)

```js
Vue.directive('scroll-show', {
  "bind": (el, binding) => {
    if (el.getBoundingClientRect().top < window.innerHeight)
      return

    el.style.opacity = '0';
    const f = () => {
      if (el.getBoundingClientRect().top < window.innerHeight) {
        el.style.opacity = '1';
        window.removeEventListener('scroll', f)
      };
    };
    window.addEventListener('scroll', f)
  }
})
```

### Разбор

- **`el.getBoundingClientRect().top < window.innerHeight`** — проверка, виден ли элемент в окне: верхняя граница элемента выше нижней границы видимой области (`window.innerHeight` — высота окна).
- **`if (el.getBoundingClientRect().top < window.innerHeight) return`** — если элемент уже виден при монтировании, ничего не делаем: он и так виден с обычной `opacity: 1`.
- **`el.style.opacity = '0'`** — элемент, который ещё ниже экрана, прячем, пока он не «доедет» до видимой области.
- **`const f = () => { ... }`** — функция-обработчик `scroll`, которую добавляем на `window` через `addEventListener('scroll', f)`.
- **`window.removeEventListener('scroll', f)`** — как только элемент попал в видимую область, показываем его (`opacity = '1'`) и снимаем слушатель, чтобы он не работал больше никогда (в том числе после прокрутки вверх, за пределы экрана).
- Имя `f` выбрано в учебных целях — чтобы функцию можно было передать в `removeEventListener`. Обычно называют осмысленно, например `onScroll`.

> В примере со слайда используется **Vue 2**-стиль: глобальный объект `Vue.directive` и хук `bind`. В Vue 3 глобальный API — это `app.directive`, а хук привязки директивы к элементу называется `mounted` (и `beforeMount`), хука `bind` в Vue 3 нет:
>
> ```js
> app.directive('scroll-show', {
>   mounted(el) {
>     // ...
>   }
> })
> ```

### Нюансы

- **Слушатель не снимается при размонтировании** — если элемент так и не прокрутился в видимую область (или компонент размонтирован раньше), `scroll`-обработчик останется висеть на `window`. В Vue 3 это лечится хуками `unmounted` / `beforeUnmount`:

```js
app.directive('scroll-show', {
  mounted(el) {
    if (el.getBoundingClientRect().top < window.innerHeight) return

    el.style.opacity = '0'
    const onScroll = () => {
      if (el.getBoundingClientRect().top < window.innerHeight) {
        el.style.opacity = '1'
        window.removeEventListener('scroll', onScroll)
      }
    }
    window.addEventListener('scroll', onScroll)
    el._onScroll = onScroll // сохраняем, чтобы снять на unmounted
  },
  unmounted(el) {
    if (el._onScroll) window.removeEventListener('scroll', el._onScroll)
  }
})
```

- **`binding` в примере не используется** — параметр объявлен, но не читается; директива работает одинаково для любого элемента.
- **Использование в шаблоне**:

```vue
<template>
  <div class="block" v-scroll-show>Появится при прокрутке</div>
</template>
```

- **Альтернатива в Vue 3** — вместо директивы с ручным `scroll`-слушателем нередко используют `IntersectionObserver` (в хуке `mounted`) или CSS-анимации появления.

## Связанные темы

- **L4 → [Component lifecycle & hooks](../L4/05-lifecycle-hooks.md)** — хуки жизненного цикла, на которые похожи хуки директив (`mounted` и др.).
- **L3 → [`v-bind`](../L3/03-v-bind.md)** и **[`v-on`](../L3/04-v-on.md)** — встроенные директивы Vue.

### Полезные ссылки

- Custom Directives: <https://vuejs.org/guide/reusability/custom-directives.html>
