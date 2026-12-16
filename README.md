# Базар — маркетплейс оголошень на Vue 3 і PHP

Лабораторна робота з веб-технологій: статичний сайт-маркетплейс «Базар» із першої лаби
(HTML + CSS) переписано як односторінковий застосунок на **Vue 3 + Vite** з каталогом товарів,
кошиком, оформленням замовлення та робочою формою оголошення. Дизайн, кольори, шрифт Onest
і БЕМ-подібні класи (`header__inner`, `card__body`, `btn--primary`…) збережено з першої лаби.

У третій лабі сайт отримав **бекенд на PHP** (тека [`api/`](api/)): товари, промокоди й замовлення
лежать у базі SQLite, а Vue-застосунок працює з ними через JSON API.

Сайт: <https://bazar.kestrel-nrg.com>

![Сторінка магазину](docs/screenshot.png)

## Запуск

Потрібні PHP 8.2+ з розширеннями `pdo_sqlite` і `mbstring`, Composer і Node.js 20.19+.
Бекенд і фронтенд запускаються у двох терміналах:

```sh
# термінал 1 — бекенд
cd api
composer dump-autoload   # автозавантаження класів
composer db              # створити базу й заповнити товарами
composer serve           # API: http://localhost:8000/api

# термінал 2 — фронтенд (з кореня проєкту)
npm install
npm run dev              # сайт: http://localhost:5173
```

Інші команди:

```sh
cd api && composer test   # перевірка API: 26 HTTP-запитів до тимчасової бази
npm run build     # збірка в теку dist/
npm run preview   # перегляд зібраної версії
npm run lint      # перевірка коду (oxlint + eslint)
```

## Сторінки

| Адреса       | Сторінка                                           |
| ------------ | -------------------------------------------------- |
| `#/`         | Головна: пошук, категорії, свіжі оголошення        |
| `#/shop`     | Магазин: пошук, фільтр, сортування, картки товарів |
| `#/product/:id` | Сторінка товару                                 |
| `#/create`   | Нове оголошення                                    |
| `#/cart`     | Кошик із промокодом                                |
| `#/checkout` | Оформлення замовлення                              |

Маршрутизатор працює в hash-режимі (`#/shop`), тому сайт відкривається з будь-якого статичного
сервера без налаштування переписування адрес.

## Бекенд (лаба № 3)

![Замовлення прийнято сервером](docs/order.png)

| Вимога | Як зроблено | Файли |
| --- | --- | --- |
| API на PHP віддає каталог у JSON | `GET /api/products` з фільтрами `category` і `city`, `GET /api/products/{id}` | `api/src/Controller/ProductController.php` |
| Дані — з бази, яку заповнив агент | SQLite через PDO: 8 категорій, 16 товарів, 3 промокоди | `api/db/schema.sql`, `api/db/seed.sql` |
| Фронтенд бере дані з бекенду | сховище `catalog` завантажує `GET /api/products` замість файлу `products.json` | `src/api.js`, `src/stores/catalog.js` |
| Замовлення | `POST /api/orders`: сервер перевіряє поля, бере ціни з бази, рахує знижку й зберігає все однією транзакцією; його помилки видно біля полів форми | `api/src/Controller/OrderController.php`, `src/views/CheckoutView.vue` |
| Власні ендпоінти | `GET /api/products/{id}/related` — блок «Схожі оголошення»; `GET /api/promo-codes/{code}` — перевірка промокоду (коди більше не лежать у JavaScript) | `ProductRepository.php`, `PromoController.php` |
| Захист від SQL-ін'єкцій | усі значення — через `prepare()` + `execute()`, є окремий тест | `api/src/Repository/` |
| Контракт, правила для агента, тест | `api/docs/API.md`, `api/AGENTS.md`, `composer test` | `api/` |

### Шлях одного запиту

`GET /api/products?category=Авто`:

1. `api/public/index.php` — точка входу: створює об'єкти й передає запит роутеру.
2. `Router` за методом і шляхом знаходить обробник — `ProductController::index`.
3. Контролер читає `category` з адреси. SQL у ньому немає.
4. `ProductRepository::all()` виконує підготовлений запит `… WHERE p.category = :category`.
5. `Response` віддає `200` і масив товарів у JSON, а `catalog.js` кладе його в сховище.

Власні оголошення з форми, як і раніше, живуть лише в браузері автора. На сервері їх немає,
тому купити власне оголошення не можна — замість «У кошик» на ньому кнопка «Відкрити».

## Як виконано вимоги другої лаби

| Вимога | Як зроблено | Файли |
| --- | --- | --- |
| Каталог ≥ 8 товарів, дані через `fetch`, стани завантаження й помилки | 16 товарів (назва, ціна, фото, категорія, місто, стан); Pinia-сховище завантажує їх через `fetch` — у другій лабі з `products.json`, тепер з API, має стани `loading` / `ready` / `error` і кнопку «Спробувати ще раз» | `src/api.js`, `src/stores/catalog.js`, `src/views/ShopView.vue` |
| Фільтр за категорією і пошук за назвою через `computed` | `filtered` і `visible` — computed-властивості; пошук із затримкою 250 мс (`refDebounced`), є ще фільтр за містом; фільтри дублюються в адресі (`?category=…&city=…&q=…`) | `src/views/ShopView.vue`, `src/components/CatalogToolbar.vue` |
| Кошик: додати, змінити кількість, видалити; лічильник і сума оновлюються одразу | Pinia-сховище `cart` з діями `add`, `increment`, `decrement`, `remove`, `clear` і computed `count`, `subtotal`, `discount`, `total`; лічильник у шапці | `src/stores/cart.js`, `src/components/AppHeader.vue`, `src/views/CartView.vue` |
| Щонайменше два власні компоненти (props + emit) | `ProductCard` (props `product`, `inCart`; подія `add`), `CartItem` (props `item`; події `increment`, `decrement`, `remove`), `QtyStepper`, `CatalogToolbar` (`v-model:search` / `category` / `sort`), `PromoForm`, `PhotoUpload`, `CartSummary`, `EmptyState`, `FormField` | `src/components/` |
| Кошик зберігається в localStorage через `watch` | `watch([items, promoCode], …, { deep: true })` записує кошик після кожної зміни; при старті дані читаються й перевіряються; зміни з іншої вкладки підхоплюються | `src/stores/cart.js` |
| Окремі повідомлення для порожнього кошика і «нічого не знайдено» | компонент `EmptyState` з різним текстом і кнопками: «Кошик порожній» / «Нічого не знайдено» + «Скинути фільтри» | `src/views/CartView.vue`, `src/views/ShopView.vue` |
| Адаптивність, без горизонтальної прокрутки на 320–375 px | медіазапити першої лаби (960 і 640 px) доповнено правилами для нових блоків і окремим запитом для 320–400 px; шапка на телефоні у два рядки | `src/assets/style.css` (розділ «АДАПТИВ») |

### Додаткові завдання

- **Оформлення замовлення з валідацією** — vee-validate + zod: ім’я та прізвище, телефон
  (`+380 XX XXX XX XX`), email, спосіб доставки (поля адреси залежать від нього), оплата,
  згода з умовами. Помилки показуються після виходу з поля, курсор переходить до першого
  неправильного поля (`src/views/CheckoutView.vue`, `src/utils/validation.js`).
- **Сортування** — спочатку нові, дешевші, дорожчі, за назвою (`src/views/ShopView.vue`).
- **Головна в стилі OLX** (`src/views/HomeView.vue`):
  - великий пошук із вибором міста: приклади запитів у полі змінюються з анімацією,
    під час набору — живі підказки з каталогу (фото, назва з виділеним збігом, ціна,
    категорія), керування з клавіатури ↑ ↓ Enter Esc, рядок «Показати всі N результатів»;
    під полем — популярні запити й лічильник «16 оголошень · 12 міст»
    (`src/components/HeroSearch.vue`);
  - кольорові кружечки категорій із кількістю оголошень (на телефоні — стрічка з прокруткою);
  - вісім свіжих оголошень із кнопкою «У кошик»;
  - коротке «Як це працює» в один рядок і заклик створити оголошення.
- **Промокоди** — знижка у відсотках або фіксована сума, з мінімальною сумою замовлення;
  код зберігається разом із кошиком, перевіряє його сервер (`src/utils/promo.js`, `src/components/PromoForm.vue`).
- **Робоча форма «Оголошення»** — перевірка полів (vee-validate + zod), фото зменшується
  в браузері до 640 px; нове оголошення одразу з’являється в магазині й зберігається в
  localStorage, власне оголошення можна зняти з публікації (`src/views/CreateView.vue`,
  `src/stores/catalog.js`, `src/components/PhotoUpload.vue`).
- Сторінка товару, фото у двох розмірах (`srcset` 400 / 800 px), лінива підвантажка сторінок.
- **Анімації** (за налаштування «зменшити рух» вимикаються, числа змінюються миттєво):
  - фото товару летить дугою до значка кошика, значок підстрибує
    (Web Animations API, `src/composables/flyToCart.js`);
  - кнопка «У кошик» зі станами: завантаження → зелене «Додано ✓»
    (`src/components/AddToCartButton.vue`);
  - лічильник кошика, суми рядків, знижка й підсумок прокручуються до нового значення
    (NumberFlow, `src/components/RollingNumber.vue`);
  - конфеті в кольорах сайту після оформлення замовлення (canvas-confetti, `src/utils/confetti.js`).

### Промокоди для перевірки

| Код        | Знижка                        |
| ---------- | ----------------------------- |
| `BAZAR10`  | −10% на все замовлення        |
| `KPI2026`  | −15% для замовлень від 1 000 ₴ |
| `MINUS300` | −300 ₴ для замовлень від 2 000 ₴ |

## Структура

```
api/                   бекенд на PHP
  public/index.php     точка входу
  src/Http/            запит, відповідь, роутер
  src/Controller/      перевірка запитів і коди відповідей
  src/Repository/      увесь SQL
  db/                  схема й дані
  tests/smoke.php      перевірка контракту
  docs/API.md          контракт
public/
  img/                 фото товарів (800 і 400 px)
src/
  api.js               запити до бекенду
  assets/style.css     стилі з першої лаби + нові блоки
  components/          компоненти (картка, рядок кошика, форми…)
  data/                категорії
  router/index.js      маршрути
  stores/              Pinia: каталог і кошик
  utils/               форматування цін, перевірка форм, обробка фото
  views/               сторінки
```

## Бібліотеки

- [Vue 3](https://vuejs.org/) 3.5, [Vite](https://vite.dev/) 8
- [vue-router](https://router.vuejs.org/) 5 — сторінки
- [Pinia](https://pinia.vuejs.org/) 4 — сховища каталогу й кошика
- [VueUse](https://vueuse.org/) 14 — `refDebounced`, `useLocalStorage`, `useEventListener`
- [vee-validate](https://vee-validate.logaretm.com/) 4 + [zod](https://zod.dev/) 3
  (`@vee-validate/zod`) — перевірка форм
- [NumberFlow](https://number-flow.barvian.me/) (`@number-flow/vue`) — числа, що прокручуються
- [canvas-confetti](https://github.com/catdad/canvas-confetti) — конфеті

## Публікація

`.github/workflows/deploy.yml`: після кожного push у `main` GitHub Actions виконує
`composer test` на PHP 8.2 і `npm ci && npm run build`, а потім викладає зібраний сайт разом з `api/`
у гілку `deploy`, звідки його забирає сервер. Якщо тест не пройшов, сайт не оновлюється.
На сервері запити `/api/*` Caddy передає в PHP-FPM; після оновлення база доповнюється новими даними,
замовлення при цьому зберігаються.

## Фото

Усі фото товарів — з [Unsplash](https://unsplash.com/) за
[ліцензією Unsplash](https://unsplash.com/license) (безкоштовне використання), зменшені й
обрізані до 4 : 3.

| Товар | Автор |
| --- | --- |
| Навушники | [C D-X](https://unsplash.com/photos/PDX_a_82obo) |
| Міський велосипед | [Chris Barbalis](https://unsplash.com/photos/Lpqg7ypu2B4) |
| Книги | [Kimberly Farmer](https://unsplash.com/photos/lUaaKCUANVI) |
| Крісло-мішок | [Anand Thakur](https://unsplash.com/photos/X4N4izJmHFQ) |
| Кросівки | [Maksim Larin](https://unsplash.com/photos/NOpsC3nWTzY) |
| Фотоапарат | [Hanson Lu](https://unsplash.com/photos/gGgoDJRD2WM) |
| Конструктор | [Xavi Cabrera](https://unsplash.com/photos/kn-UmDZQDjM) |
| Гітара | [Harshveen Kalsi](https://unsplash.com/photos/kyCFXYIO0LA) |
| Клавіатура | [Bruce](https://unsplash.com/photos/2BmIqyTdW-I) |
| Джинсова куртка | [kemal alkan](https://unsplash.com/photos/_BDBEP0ePQc) |
| Кавоварка | [Jakub Żerdzicki](https://unsplash.com/photos/A_90G6Ta56A) |
| Настільна гра | [Nik Korba](https://unsplash.com/photos/3WceTBlUoMs) |
| Самокат | [Kelly Sikkema](https://unsplash.com/photos/tRgJCEqnuSc) |
| Намет | [Jesse Gardner](https://unsplash.com/photos/wTVr4HR4SBI) |
| Монстера | [Pawel Czerwinski](https://unsplash.com/photos/MPfS0DmCFFE) |
| Зимові шини | [Robert Laursoo](https://unsplash.com/photos/WHPOFFzY9gU) |
