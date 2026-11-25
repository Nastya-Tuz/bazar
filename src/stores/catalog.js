import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { useLocalStorage } from '@vueuse/core'
import { assetUrl } from '@/utils/format'

// ===== КАТАЛОГ ТОВАРІВ =====
// товари лежать у public/products.json і підвантажуються через fetch
export const useCatalogStore = defineStore('catalog', () => {
  const loaded = ref([])
  // оголошення, додані користувачем через форму, — зберігаються в браузері
  const listings = useLocalStorage('bazar-listings', [])
  // спільний список: спершу власні оголошення, далі товари з products.json
  const products = computed(() => [...listings.value, ...loaded.value])
  // міста з оголошень (без повторів, за абеткою) — для фільтра й пошуку на головній
  const cities = computed(() =>
    [...new Set(products.value.map((p) => p.city))].sort((a, b) => a.localeCompare(b, 'uk')),
  )

  // стан завантаження: idle → loading → ready | error
  const status = ref('idle')
  const error = ref('')

  const isLoading = computed(() => status.value === 'loading')
  const isError = computed(() => status.value === 'error')

  async function load({ force = false } = {}) {
    // не завантажуємо вдруге, якщо дані вже є (перехід між сторінками)
    if (status.value === 'loading' || (status.value === 'ready' && !force)) return

    status.value = 'loading'
    error.value = ''
    try {
      const response = await fetch(assetUrl('products.json'))
      if (!response.ok) throw new Error(`сервер відповів ${response.status}`)
      const data = await response.json()
      loaded.value = data.map((p) => ({
        ...p,
        image: assetUrl(p.image),
        imageSmall: assetUrl(p.imageSmall),
      }))
      status.value = 'ready'
    } catch (e) {
      error.value = `Не вдалося завантажити товари (${e.message}).`
      status.value = 'error'
    }
  }

  function getById(id) {
    return products.value.find((p) => p.id === id)
  }

  // нове оголошення з форми — одразу з'являється в магазині (реактивно)
  function addListing(data) {
    const listing = {
      id: `u${Date.now().toString(36)}`,
      title: data.title,
      price: data.price,
      category: data.category,
      city: data.city,
      condition: data.condition,
      description: data.description,
      phone: data.phone,
      image: data.image || '',
      imageSmall: '',
      alt: data.title,
      createdAt: new Date().toISOString(),
      own: true,
    }
    listings.value = [listing, ...listings.value]
    return listing
  }

  function removeListing(id) {
    listings.value = listings.value.filter((p) => p.id !== id)
  }

  return {
    products,
    listings,
    cities,
    status,
    error,
    isLoading,
    isError,
    load,
    getById,
    addListing,
    removeListing,
  }
})
