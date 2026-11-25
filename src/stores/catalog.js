import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { assetUrl } from '@/utils/format'

// ===== КАТАЛОГ ТОВАРІВ =====
// товари лежать у public/products.json і підвантажуються через fetch
export const useCatalogStore = defineStore('catalog', () => {
  const products = ref([])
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
      products.value = data.map((p) => ({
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

  return { products, status, error, isLoading, isError, load, getById }
})
