# `$0` в консоли браузера

## Кратко

`$0` — это ссылка на **элемент, который сейчас выбран в панели Elements** DevTools.

```js
$0 // DOM-элемент, выделенный в Elements
```

Работает в консоли Chrome DevTools (и аналогично в Edge). В обычном коде страницы `$0` **не существует** — это команда консоли, а не часть JavaScript или Vue.

---

## Как пользоваться

1. Откройте DevTools (`F12`).
2. Перейдите на вкладку **Elements**.
3. Выберите любой элемент в дереве.
4. Перейдите в **Console** и введите `$0`.

```js
$0.tagName          // 'BUTTON'
$0.textContent      // текст элемента
$0.classList        // DOMTokenList
$0.id
$0.getBoundingClientRect()
```

### `$1` … `$4`

Кроме `$0`, доступны ссылки на **предыдущие** выбранные элементы:

```js
$0 // текущий
$1 // предыдущий
$2 // предпредыдущий
```

### Это «живая» ссылка

`$0` — геттер, который возвращает текущий выбранный элемент. Если выбрать другой элемент в Elements, `$0` начнёт указывать на него.

Если нужен снимок, сохраните ссылку в переменную:

```js
const el = $0;
```

Если ничего не выбрано, `$0` равен `undefined`.

---

## Что можно делать через `$0`

### Читать и менять DOM

```js
$0.style.background = 'tomato';
$0.textContent = 'Изменено из консоли';
$0.hidden = true;
```

Изменения сразу видны на странице, но исчезнут после перезагрузки.

### Вызывать методы элемента

```js
$0.click();
$0.focus();
$0.scrollIntoView();
```

Это удобно для проверки обработчиков: клик из консоли проходит через настоящий DOM-событийный путь.

### Отправлять события

```js
$0.dispatchEvent(new Event('input', { bubbles: true }));
$0.dispatchEvent(new MouseEvent('click', { bubbles: true }));
```

Для Vue-полей это может обновить `v-model`, если событие всплывает и имеет нужный тип.

### Копировать и инспектировать

```js
copy($0.outerHTML);   // скопировать разметку в буфер обмена
console.dir($0);      // показать объект со свойствами
inspect($0);          // открыть элемент в Elements
```

### Слушатели событий

В Chrome DevTools:

```js
getEventListeners($0);       // список обработчиков элемента
monitorEvents($0, 'click');  // логировать события click
unmonitorEvents($0);         // остановить логирование
```

---

## `$0` и Vue

В **dev-сборке** Vue 3 на DOM-элементах есть отладочные ссылки. Их можно смотреть через `$0`:

```js
$0.__vueParentComponent  // внутренний экземпляр компонента
$0.__vnode               // VNode элемента
```

Полезные поля внутреннего экземпляра:

```js
const instance = $0.__vueParentComponent;

instance.props;        // props компонента
instance.setupState;   // состояние из setup() / <script setup>
instance.proxy;        // публичный экземпляр (this)
instance.emit;         // emit компонента
instance.exposed;      // то, что открыто через defineExpose()
```

Пример: выберите в Elements корневой элемент компонента счётчика.

```js
$0.__vueParentComponent.setupState.count   // значение из setup
$0.__vueParentComponent.proxy.count        // то же через публичный proxy
$0.__vueParentComponent.emit('change', 1)  // вызвать событие компонента
```

`setupState` — это `proxyRefs`, поэтому верхнеуровневые `ref` из `<script setup>` читаются **без `.value`**:

```js
// если в компоненте: const count = ref(0)
$0.__vueParentComponent.setupState.count // 0, а не RefImpl
```

### `__vue_app__`

На корневом контейнере приложения (обычно `#app`) доступен экземпляр приложения:

```js
// выберите <div id="app"> в Elements
$0.__vue_app__;
$0.__vue_app__.version;
$0.__vue_app__.config.globalProperties;
```

На произвольном элементе внутри приложения `__vue_app__` не будет — только на контейнере, в который монтировали приложение.

### Важно

- `__vueParentComponent`, `__vnode` и `__vue_app__` — **отладочные внутренности**, а не публичный API.
- В production-сборке этих свойств обычно нет.
- На них нельзя опираться в коде приложения — только для разовой отладки в консоли.

---

## `$0` и Vue Devtools: `$vm0`

Если установлено расширение **Vue Devtools**:

- `$0` — это **DOM-элемент**, выбранный в Elements;
- `$vm0` — это **экземпляр компонента**, выбранный в панели Vue Devtools.

```js
$vm0          // выбранный компонент
$vm0.$props   // его props
$vm0.$emit    // вызов события
```

`$vm0` появляется только при установленном Vue Devtools и выбранном компоненте. Набор доступных полей зависит от версии Devtools.

---

## Соседние команды консоли

| Команда | Что делает |
|---|---|
| `$0` … `$4` | выбранные элементы в Elements |
| `$()` | `document.querySelector()` |
| `$$()` | `document.querySelectorAll()` (возвращает массив) |
| `$x()` | XPath-запрос |
| `$_` | результат последнего выражения в консоли |
| `copy(value)` | копирует значение в буфер обмена |
| `inspect(value)` | открывает DOM-узел в Elements |
| `getEventListeners(el)` | слушатели элемента (Chrome) |
| `monitorEvents(el, type)` | логирует события элемента (Chrome) |

`$0` не имеет отношения к jQuery: `$` в jQuery — это функция, а `$0` — команда DevTools.

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| Использовать `$0` в коде приложения | `ReferenceError: $0 is not defined` | `document.querySelector(...)` или template ref |
| Ожидать, что `$0` не изменится | это живой геттер текущего выбора | сохранить `const el = $0` |
| `$0` равен `undefined` | элемент не выбран в Elements | выбрать узел в Elements |
| Искать `__vueParentComponent` в production | отладочных свойств нет | использовать dev-сборку |
| Путать `$0` и `$vm0` | `$0` — DOM-элемент, `$vm0` — компонент | выбрать нужное в Elements или Vue Devtools |
| Ожидать `$0` в Node.js | это API DevTools, а не языка | использовать браузерную консоль |

---

## Мини-практика

1. Запустите dev-сервер и откройте приложение в браузере.
2. В Elements выберите кнопку.
3. В Console выполните:

```js
$0;
$0.tagName;
$0.click();
```

4. Выберите корневой элемент компонента и посмотрите:

```js
$0.__vueParentComponent;
$0.__vueParentComponent.props;
$0.__vueParentComponent.setupState;
```

5. Если установлен Vue Devtools — выберите компонент в его панели и сравните:

```js
$0;    // DOM
$vm0;  // компонент
```

Проверь себя:

1. Чем `$0` отличается от `$vm0`?
2. Почему `$0` нельзя использовать в исходниках приложения?
3. Почему `$0` может измениться между двумя вводами в консоли?
4. Почему `__vueParentComponent` может отсутствовать?
5. Как сохранить ссылку на выбранный элемент?

---

## Ссылки

- Chrome DevTools — Console utilities: <https://developer.chrome.com/docs/devtools/console/utilities/>
- Chrome DevTools — Inspect and edit pages: <https://developer.chrome.com/docs/devtools/dom/>
- Vue Devtools: <https://devtools.vuejs.org/>
- Предыдущая тема: [L3 → `v-for`](06-v-for.md)
