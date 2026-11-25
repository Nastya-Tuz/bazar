import { createApp } from 'vue'
import { createPinia } from 'pinia'

// спільні стилі сайту (перенесені з першої лаби) — підключаємо першими,
// щоб стилі компонентів (наприклад, кнопки «У кошик») ішли після них і мали перевагу
import './assets/style.css'

import App from './App.vue'
import router from './router'
import RollingNumber from './components/RollingNumber.vue'

const app = createApp(App)

app.use(createPinia())
app.use(router)
// «живі» числа (лічильник кошика, суми) потрібні в кількох компонентах — реєструємо глобально
app.component('RollingNumber', RollingNumber)

app.mount('#app')
