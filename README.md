# Базар — маркетплейс оголошень на Vue 3

Лабораторна робота з веб-технологій: статичний сайт-маркетплейс «Базар» із першої лаби
(HTML + CSS) переписано як односторінковий застосунок на **Vue 3 + Vite** з каталогом товарів,
кошиком, оформленням замовлення та робочою формою оголошення. Дизайн, кольори, шрифт Onest
і БЕМ-подібні класи (`header__inner`, `card__body`, `btn--primary`…) збережено з першої лаби.

Сайт: <https://bazar.kestrel-nrg.com>

![Сторінка магазину](docs/screenshot.png)

## Запуск

Потрібен Node.js 20.19 або новіший.

```sh
npm install
npm run dev       # режим розробки: http://localhost:5173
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

## Як виконано вимоги

| Вимога | Як зроблено | Файли |
| --- | --- | --- |
| Каталог ≥ 8 товарів, дані через `fetch`, стани завантаження й помилки | 16 товарів (назва, ціна, фото, категорія, місто, стан) у `public/products.json`; Pinia-сховище завантажує їх через `fetch`, має стани `loading` / `ready` / `error` і кнопку «Спробувати ще раз» | `public/products.json`, `src/stores/catalog.js`, `src/views/ShopView.vue` |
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
  код зберігається разом із кошиком (`src/data/promo.js`, `src/components/PromoForm.vue`).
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
public/
  products.json        дані каталогу
  img/                 фото товарів (800 і 400 px)
src/
  assets/style.css     стилі з першої лаби + нові блоки
  components/          компоненти (картка, рядок кошика, форми…)
  data/                категорії та промокоди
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
`npm ci && npm run build` (Node 22) і викладає вміст `dist/` у гілку `deploy`,
звідки сервер забирає готову статику.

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
