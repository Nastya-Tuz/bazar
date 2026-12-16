-- ===== СХЕМА БАЗИ БАЗАРУ (SQLite) =====
-- IF NOT EXISTS — щоб composer db можна було запускати повторно, не втрачаючи замовлень

CREATE TABLE IF NOT EXISTS categories (
    name TEXT PRIMARY KEY,            -- 'Електроніка' — так само категорія зветься у фільтрі й адресі
    sort INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS products (
    id          TEXT PRIMARY KEY,     -- 'p1': цей id зберігає кошик у localStorage
    title       TEXT NOT NULL,
    price       INTEGER NOT NULL CHECK (price > 0),   -- гривні
    category    TEXT NOT NULL REFERENCES categories (name),
    city        TEXT NOT NULL,
    condition   TEXT NOT NULL CHECK (condition IN ('new', 'used')),
    description TEXT NOT NULL,
    image       TEXT NOT NULL,        -- img/headphones-800.jpg (файли лежать у фронтенді)
    image_small TEXT NOT NULL,
    alt         TEXT NOT NULL,
    created_at  TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS products_category ON products (category);

CREATE TABLE IF NOT EXISTS promo_codes (
    code      TEXT PRIMARY KEY,
    type      TEXT NOT NULL CHECK (type IN ('percent', 'fixed')),
    value     INTEGER NOT NULL CHECK (value > 0),     -- відсотки або гривні
    min_total INTEGER NOT NULL DEFAULT 0,             -- від якої суми діє
    label     TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    customer   TEXT NOT NULL,
    phone      TEXT NOT NULL,
    email      TEXT NOT NULL,
    delivery   TEXT NOT NULL CHECK (delivery IN ('nova', 'courier', 'pickup')),
    city       TEXT NOT NULL DEFAULT '',
    address    TEXT NOT NULL DEFAULT '',
    payment    TEXT NOT NULL CHECK (payment IN ('cash', 'card')),
    comment    TEXT NOT NULL DEFAULT '',
    promo_code TEXT,                  -- NULL — без промокоду
    subtotal   INTEGER NOT NULL,
    discount   INTEGER NOT NULL,
    total      INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ціна копіюється в замовлення: якщо товар потім подорожчає, старе замовлення не зміниться
CREATE TABLE IF NOT EXISTS order_items (
    order_id   INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
    product_id TEXT NOT NULL REFERENCES products (id),
    qty        INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 10),
    price      INTEGER NOT NULL,
    PRIMARY KEY (order_id, product_id)
);
