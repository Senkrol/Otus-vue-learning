# URL API & Location

## Кратко

`window.location` возвращает объект **`Location`** — информацию об адресе текущей страницы браузера. Свойства у него **идентичны URL API**: то же самое можно получить через `new URL(...)`.

```js
window.location.href        // 'https://example.com:8080/catalog/shoes?page=2&sort=price#reviews'
new URL(window.location.href) // URL с теми же свойствами
```

## Свойства

| Свойство | Что содержит | Значение для примера выше |
|---|---|---|
| `href` | полный URL | `https://example.com:8080/catalog/shoes?page=2&sort=price#reviews` |
| `protocol` | то, что стоит перед `:` | `https:` |
| `host` | доменное имя + порт | `example.com:8080` |
| `hostname` | доменное имя | `example.com` |
| `port` | строка с номером порта | `8080` |
| `pathname` | путь | `/catalog/shoes` |
| `search` | query-строка | `?page=2&sort=price` |
| `hash` | хэш (якорь) | `#reviews` |

```js
const { protocol, hostname, port, pathname, search, hash } = window.location
```

- **`href` — содержит полный URL** целиком: протокол, хост, порт, путь, query и hash.
- **`protocol` — то, что стоит перед `":"`** — вместе с двоеточием (`'https:'`, `'http:'`).
- **`host`, `hostname` — доменное имя**: `host` включает порт, если он указан, `hostname` — только само имя.
- **`port` — строка с номером порта** (именно строка, а не число); если порт не указан явно, значение — пустая строка `''`.
- **`pathname`, `search`, `hash` — части URL**: путь без хоста, query-строка вместе с `?` и якорь вместе с `#`.

## URL API vs Location

```js
// Location — адрес текущей страницы (только чтение + переходы)
location.pathname           // '/catalog/shoes'
location.assign('/cart')    // переход (добавляет запись в историю)

// URL — произвольный адрес: можно создавать и разбирать
const url = new URL('https://example.com:8080/catalog/shoes?page=2#reviews')
url.hostname                 // 'example.com'
url.searchParams.get('page') // '2' — у Location такого удобного доступа нет
```

- **`Location`** описывает **текущий** адрес страницы: его свойства доступны прямо на `window.location`, а присвоение `location.href = '...'` или вызов `location.assign(...)` — это переход по адресу.
- **`URL`** — конструктор для **любого** адреса: тот же набор свойств плюс удобные методы (`searchParams`, `URL.canParse()` и др.).
- **`URL` можно построить от текущего адреса** — второй аргумент задаёт базу:

```js
const api = new URL('/api/products', window.location.origin)
api.href // 'https://example.com:8080/api/products'
```

## Как это относится к роутингу

- **Клиентский роутер читает `location`**, чтобы понять, какой маршрут активен: `location.pathname` (+ `search`) для history-режима, `location.hash` — для hash-режима.
- **Смена адреса без перезагрузки** делается через History API (`history.pushState` / `replaceState`), а не через `location.href = ...` — последнее инициирует полный запрос новой страницы.
- **События изменения адреса**: `popstate` (кнопки «назад/вперёд») и `hashchange` (изменение `hash`) — на них и подписывается роутер.

## Нюансы

- **`search` и `hash` включают свой разделитель** — `'?page=2'`, `'#reviews'`; если части нет — пустая строка `''`.
- **`pathname` всегда начинается с `/`** и не содержит query-строку.
- **`host` ≠ `hostname`** — разница видна только при указанном порте: `example.com:8080` против `example.com`.
- **`href` — это не только чтение**: `location.href = '/cart'` переходит по адресу (в отличие от свойств `pathname`, которые так просто не присвоить).
- **Порт по умолчанию опускается**: для `https://example.com` свойство `port` будет `''`, а не `'443'`.

## Связанные темы

- **[Роутинг](02-routing.md)** — клиентский роутинг строится на разборе адреса и History API.

### Полезные ссылки

- `Location`: <https://developer.mozilla.org/ru/docs/Web/API/Location>
- `URL`: <https://developer.mozilla.org/ru/docs/Web/API/URL>
- Введение в History API: <https://developer.mozilla.org/ru/docs/Web/API/History_API/Working_with_the_History_API>
