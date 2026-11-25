import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import RollingNumber from './components/RollingNumber.vue'

// спільні стилі сайту (перенесені з першої лаби)
import './assets/style.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)
// «живі» числа (лічильник кошика, суми) потрібні в кількох компонентах — реєструємо глобально
app.component('RollingNumber', RollingNumber)

app.mount('#app')
