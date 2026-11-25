import { createRouter, createWebHashHistory } from 'vue-router'

// hash-історія (#/shop): статичний сервер віддає лише index.html,
// тож оновлення сторінки не дає 404 без додаткових налаштувань
const router = createRouter({
  history: createWebHashHistory(import.meta.env.BASE_URL),
  routes: [],
})

export default router
