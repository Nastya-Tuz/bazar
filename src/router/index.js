import { createRouter, createWebHashHistory } from 'vue-router'
import HomeView from '@/views/HomeView.vue'

// hash-історія (#/shop): статичний сервер віддає лише index.html,
// тож оновлення сторінки не дає 404 без додаткових налаштувань
const router = createRouter({
  history: createWebHashHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'home', component: HomeView, meta: { title: 'Маркетплейс оголошень' } },
    // інші сторінки завантажуються окремими шматками лише при переході
    {
      path: '/shop',
      name: 'shop',
      component: () => import('@/views/ShopView.vue'),
      meta: { title: 'Магазин' },
    },
    {
      path: '/product/:id',
      name: 'product',
      component: () => import('@/views/ProductView.vue'),
      props: true,
      meta: { title: 'Оголошення' },
    },
    {
      path: '/create',
      name: 'create',
      component: () => import('@/views/CreateView.vue'),
      meta: { title: 'Нове оголошення' },
    },
    {
      path: '/cart',
      name: 'cart',
      component: () => import('@/views/CartView.vue'),
      meta: { title: 'Кошик' },
    },
    {
      path: '/checkout',
      name: 'checkout',
      component: () => import('@/views/CheckoutView.vue'),
      meta: { title: 'Оформлення замовлення' },
    },
    // невідома адреса — на головну
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
  // при переході між сторінками — нагору, «назад» — на попередню позицію
  scrollBehavior(to, from, savedPosition) {
    return savedPosition ?? { top: 0 }
  },
})

// заголовок вкладки браузера для кожної сторінки
router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} — Базар` : 'Базар'
})

export default router
