# CSS во Vue: препроцессоры

## Кратко

Во Vue можно использовать любые CSS-препроцессоры — **SCSS/Sass, Less, Stylus**. Достаточно указать атрибут `lang` на `<style>`:

```vue
<template>
  <div id="app">...</div>
</template>

// Pay attention to attr - lang
<style lang="stylus">
#app
  ...
</style>
```

Тезисы со слайда:

- Все основные препроцессоры (`scss`/`sass`/`less`/`stylus`) легко встраиваются в проект через добавление loader'ов в **webpack/vite** конфигурацию.
- Во время запуска проекта через **vue ui** можно выбрать препроцессор.

Главное, что нужно запомнить со слайда: **`lang`** — это и есть переключатель препроцессора для конкретного `<style>`-блока.

---

## `lang` на `<style>`

Атрибут `lang` сообщает инструментам сборки (и SFC-компилятору), каким препроцессором обрабатывать блок:

| `lang` | Препроцессор | Расширение в проекте |
|---|---|---|
| `scss` | SCSS-синтаксис Sass | `*.scss` |
| `sass` | Sass-синтаксис (отступы, без `;` и `{}`) | `*.sass` |
| `less` | Less | `*.less` |
| `stylus` | Stylus | `*.styl` |
| `postcss` | PostCSS-плагины | — |

```vue
<style lang="scss">
#app {
  .title { color: red; }
}
</style>

<style lang="sass">
#app
  .title
    color: red
</style>

<style lang="less">
#app {
  .title { color: red; }
}
</style>

<style lang="stylus">
#app
  .title
    color red
</style>
```

Без `lang` блок считается обычным CSS, и SCSS/отступы/переменные в нём работать не будут — будет ошибка парсинга или «непонятные» правила.

### `lang` + `scoped` + `module`

Атрибуты комбинируются:

```vue
<style lang="scss" scoped>
.card {
  .title { color: red; }
}
</style>

<style lang="scss" module>
.red { color: red; }
</style>
```

`scoped` и `lang` не конфликтуют: препроцессор отрабатывает первым, затем SFC-компилятор добавляет `data-v-[hash]` — см. [L3 → CSS во Vue: `scoped`](12-css-scoped.md).

---

## Установка

Сам по себе `lang` ничего не делает — нужен соответствующий пакет-препроцессор, который подхватит сборщик.

### Vite

Достаточно установить нужный препроцессор — Vite подхватит его **без дополнительной конфигурации**:

```bash
npm install -D sass
# или
npm install -D less
# или
npm install -D stylus
```

Необязательно, но можно и добавить общие данные для всех SCSS-блоков в `vite.config.js`:

```js
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
  plugins: [vue()],
  css: {
    preprocessorOptions: {
      scss: {
        additionalData: `@use "@/styles/variables.scss" as *;`,
      },
    },
  },
});
```

Теперь переменные и миксины из `variables.scss` доступны в каждом `<style lang="scss">` без ручного импорта.

### Webpack (vue-loader)

Здесь пакетов больше: нужен сам препроцессор и соответствующий **loader**.

```bash
npm install -D sass sass-loader
# или
npm install -D less less-loader
# или
npm install -D stylus stylus-loader
```

В `webpack.config.js`:

```js
module.exports = {
  module: {
    rules: [
      {
        test: /\.s[ac]ss$/i,
        use: ['style-loader', 'css-loader', 'sass-loader'],
      },
      {
        test: /\.less$/i,
        use: ['style-loader', 'css-loader', 'less-loader'],
      },
    ],
  },
};
```

`vue-loader` сам передаст содержимое `<style lang="...">` в соответствующий конфиг правил — по сути это та же настройка препроцессоров, что и в обычном проекте.

Современные версии `sass-loader` с Dart Sass требуют пакет `sass` (или `sass-embedded`). Для старых проектов с `node-sass` возможны проблемы на новых Node.js — лучше использовать `sass`.

### Vue CLI / `vue ui`

В проектах на Vue CLI препроцессор выбирается при создании:

```bash
vue create my-app
# → Pick a CSS pre-processor (PostCSS, Autoprefixer and CSS Modules are supported by default):
#    Sass/SCSS (with dart-sass)
#    Less
#    Stylus
```

Через графический интерфейс:

```bash
vue ui
```

В нём при создании/настройке проекта тоже можно выбрать препроцессор (и добавить плагин). Для Vue CLI 3+ это настраивается в `vue.config.js`/зависимостях проекта.

---

## Зачем препроцессоры

- **Вложенность** селекторов — структура CSS повторяет структуру DOM.
- **Переменные** (`$primary` в SCSS, `@primary` в Less).
- **Миксины / функции** — переиспользуемые наборы свойств.
- **Импорты / модули** (`@use`, `@import`) — общие стили по файлам.
- Математика, циклы, условия в SCSS/Stylus.

```scss
$primary: #42b883;

@mixin flex-center {
  display: flex;
  align-items: center;
  justify-content: center;
}

.card {
  @include flex-center;
  padding: 16px;

  .title {
    color: $primary;
  }

  &:hover .title {
    text-decoration: underline;
  }
}
```

`&` — ссылка на родительский селектор; со `scoped` она компилируется корректно, потому что препроцессор сначала разворачивает вложенность, а потом Vue добавляет `[data-v-…]`.

---

## Препроцессоры + `scoped` + deep selectors

Внутри `<style lang="scss" scoped>` deep-селекторы пишутся так же:

```vue
<style lang="scss" scoped>
.parent {
  :deep(.title) {
    color: red;
  }
}
</style>
```

Компилируется в `.parent[data-v-7ba5bd90] .title { color: red; }`.

- Не используйте устаревшие `::v-deep`/`/deep/`/`>>>` — во Vue 3 их заменяет `:deep(...)`, и она одинаково понимается всеми препроцессорами.
- Если пишете `:deep()` внутри вложенности, атрибут `[data-v-…]` остаётся на родителе — то, что внутри `:deep()` уже не scoped:

```scss
.parent {
  :deep(.child) {
    .inner { color: red; } // тоже не scoped
  }
}
```

---

## `v-bind()` и препроцессоры

`v-bind()` в стилях работает и внутри `<style lang="scss">`:

```vue
<script setup>
import { ref } from 'vue';
const color = ref('#42b883');
</script>

<style lang="scss" scoped>
.text {
  color: v-bind(color);
}
</style>
```

Препроцессор обрабатывает блок, а `v-bind()` превращается в CSS-переменную (`var(--7ba5bd90-color)`) уже на этапе SFC-компиляции.

---

## Что выбрать

| Ситуация | Вариант |
|---|---|
| Новый проект на Vite | `sass` (SCSS) — самый распространённый |
| Нужна вложенность без тяжёлого синтаксиса | Less |
| Нравится краткий синтаксис без `;` и `{}` | Stylus |
| Проект на Vue CLI с прошлых времен | то, что уже настроено (обычно SCSS) |

Менять препроцессор посреди проекта можно, но придётся переписать стили под другой синтаксис — поэтому выбор обычно делают на старте. Vue 3 официально поддерживает любой из них: важна именно настройка сборщика (пакет + loader/поддержка Vite) и `lang` в `<style>`.

---

## Частые ошибки

| Ошибка | Что происходит | Как исправить |
|---|---|---|
| Писать SCSS в `<style scoped>` без `lang="scss"` | синтаксис не понимается, ошибка парсинга | добавить `lang="scss"` |
| Указать `lang="scss"`, но не установить `sass` | ошибка сборки: preprocessor dependency "sass" not found | `npm i -D sass` |
| В webpack установить `sass`, но забыть `sass-loader` | сборка не обрабатывает SCSS | установить и настроить `sass-loader` |
| Использовать `node-sass` на новых Node.js | ошибки нативной сборки | перейти на `sass` (Dart Sass) |
| Путать `lang="scss"` и `lang="sass"` | в `sass` нет `;`/`{}`, код с фигурными скобками падает | выбрать нужный синтаксис |
| `::v-deep` / `/deep/` в SCSS | устаревший синтаксис / ошибка `@vue/compiler-sfc` | `:deep(.selector)` |
| Импортировать общие переменные в каждый блок вручную | дублирование | `additionalData` (Vite) или `prependData`/`additionalData` (vue-loader) |
| `@import` vs `@use` в новых Sass | `@import` устарел | `@use ... as *` |

---

## Мини-практика

1. Добавьте в компонент `<style lang="scss" scoped>` с вложенным селектором `.card { .title { color: red; } }` — убедитесь, что сборка проходит после `npm i -D sass`.
2. Повторите то же с `lang="less"` (`npm i -D less`) и `lang="sass"` (синтаксис с отступами) — сравните скомпилированный результат в DevTools.
3. Создайте `src/styles/variables.scss` и подключите его через `css.preprocessorOptions.scss.additionalData` в `vite.config.js` — используйте переменную в компоненте без импорта.
4. Попробуйте `:deep(.inner)` внутри вложенного SCSS-селектора и посмотрите скомпилированный CSS в DevTools.
5. Используйте `v-bind(color)` внутри `<style lang="scss" scoped>` и убедитесь, что стиль остался реактивным.

Проверь себя:

1. Каким атрибутом подключается препроцессор в SFC и что произойдёт без него?
2. Чем `lang="scss"` отличается от `lang="sass"`?
3. Нужно ли настраивать Vite для SCSS, если установлен пакет `sass`? А webpack?
4. Какие пакеты нужны для SCSS в Vue CLI / webpack-проекте?
5. Как сделать переменные и миксины доступными во всех `<style lang="scss">` без ручного импорта?
6. Как писать deep-селекторы внутри SCSS-вложенности?
7. Работает ли `v-bind()` в стилях с препроцессором?
8. Почему `scoped` и `lang="scss"` не конфликтуют — в каком порядке они применяются?

---

## Ссылки

- Vue.js — Using Pre-processors (`<style lang>`): <https://vuejs.org/api/sfc-css-features.html#pre-processors>
- Vite — CSS Pre-processors: <https://vite.dev/guide/features.html#css-pre-processors>
- Sass (Dart Sass): <https://sass-lang.com/>
- Less: <https://lesscss.org/>
- Stylus: <https://stylus-lang.com/>
- Vue Loader — Pre-processors: <https://vue-loader.vuejs.org/guide/pre-processors.html>
- Предыдущая тема: [L3 → CSS во Vue: `scoped`](12-css-scoped.md)
- Связанная тема: [L3 → Vue и шаблоны: `<template>` → VNode → DOM](09-vue-templates-and-vdom.md)
