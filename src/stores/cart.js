import { ref, computed, watch } from 'vue'
import { defineStore } from 'pinia'
import { useEventListener } from '@vueuse/core'

// найбільша кількість одного товару в кошику
export const MAX_QTY = 10

const STORAGE_KEY = 'bazar-cart'

// перевірка однієї позиції: у localStorage може лежати що завгодно
function isValidItem(item) {
  return (
    item &&
    typeof item.id === 'string' &&
    typeof item.title === 'string' &&
    Number.isFinite(item.price) &&
    Number.isInteger(item.qty) &&
    item.qty >= 1 &&
    item.qty <= MAX_QTY
  )
}

// читаємо збережений кошик; зіпсовані дані просто ігноруємо
function readSaved() {
  try {
    const data = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null')
    return {
      items: Array.isArray(data?.items) ? data.items.filter(isValidItem) : [],
    }
  } catch {
    return { items: [] }
  }
}

// ===== КОШИК =====
// позиція кошика зберігає копію потрібних полів товару, щоб кошик
// показувався одразу, ще до завантаження каталогу
export const useCartStore = defineStore('cart', () => {
  const saved = readSaved()
  const items = ref(saved.items)

  // ===== ЗБЕРЕЖЕННЯ =====
  // будь-яка зміна кошика (додали, змінили кількість, видалили) → localStorage;
  // deep: true — щоб спрацьовувало і на зміну qty всередині позиції
  watch(
    items,
    (value) => {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ items: value }))
      } catch {
        // сховище недоступне (приватний режим, переповнення) — кошик працює й без нього
      }
    },
    { deep: true },
  )

  // кошик змінили в іншій вкладці — підтягуємо ті самі дані сюди
  useEventListener(window, 'storage', (event) => {
    if (event.key === STORAGE_KEY) items.value = readSaved().items
  })

  // кількість товарів (з урахуванням штук) — для лічильника в шапці
  const count = computed(() => items.value.reduce((sum, item) => sum + item.qty, 0))
  // сума без знижки
  const subtotal = computed(() =>
    items.value.reduce((sum, item) => sum + item.price * item.qty, 0),
  )
  const isEmpty = computed(() => items.value.length === 0)

  function find(id) {
    return items.value.find((item) => item.id === id)
  }

  function quantityOf(id) {
    return find(id)?.qty ?? 0
  }

  function add(product, qty = 1) {
    const item = find(product.id)
    if (item) {
      item.qty = Math.min(item.qty + qty, MAX_QTY)
      return
    }
    items.value.push({
      id: product.id,
      title: product.title,
      price: product.price,
      category: product.category,
      city: product.city,
      image: product.imageSmall || product.image || '',
      qty: Math.min(qty, MAX_QTY),
    })
  }

  function increment(id) {
    const item = find(id)
    if (item && item.qty < MAX_QTY) item.qty++
  }

  // мінімум — 1 штука; щоб прибрати товар, є окрема кнопка «Видалити»
  function decrement(id) {
    const item = find(id)
    if (item && item.qty > 1) item.qty--
  }

  function remove(id) {
    items.value = items.value.filter((item) => item.id !== id)
  }

  function clear() {
    items.value = []
  }

  return {
    items,
    count,
    subtotal,
    isEmpty,
    quantityOf,
    add,
    increment,
    decrement,
    remove,
    clear,
  }
})
