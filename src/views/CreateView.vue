<script setup>
import { ref, nextTick } from 'vue'
import { useForm } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import { z } from 'zod'
import { useCatalogStore } from '@/stores/catalog'
import { CATEGORY_NAMES } from '@/data/categories'
import { phoneSchema, lazyValidation } from '@/utils/validation'
import FormField from '@/components/FormField.vue'
import PhotoUpload from '@/components/PhotoUpload.vue'

const catalog = useCatalogStore()

// ===== ПРАВИЛА ПЕРЕВІРКИ (zod) =====
const schema = toTypedSchema(
  z.object({
    title: z
      .string()
      .trim()
      .min(3, 'Назва — щонайменше 3 символи')
      .max(80, 'Назва — не довше 80 символів'),
    category: z.string().refine((v) => CATEGORY_NAMES.includes(v), 'Оберіть категорію'),
    price: z.coerce
      .number({ invalid_type_error: 'Вкажіть ціну числом' })
      .int('Ціна — ціле число гривень')
      .positive('Ціна має бути більшою за 0')
      .max(1_000_000, 'Занадто велика ціна'),
    condition: z.enum(['new', 'used']),
    description: z
      .string()
      .trim()
      .min(20, 'Опишіть товар хоча б 20 символами')
      .max(1000, 'Опис — не довше 1000 символів'),
    city: z.string().trim().min(2, 'Вкажіть місто'),
    phone: phoneSchema,
  }),
)

const { defineField, errors, handleSubmit, resetForm, isSubmitting } = useForm({
  validationSchema: schema,
  initialValues: {
    title: '',
    category: '',
    price: '',
    condition: 'new',
    description: '',
    city: '',
    phone: '',
  },
})

// кожне поле — пара [значення для v-model, атрибути для v-bind]
const [title, titleAttrs] = defineField('title', lazyValidation)
const [category, categoryAttrs] = defineField('category', lazyValidation)
const [price, priceAttrs] = defineField('price', lazyValidation)
const [condition] = defineField('condition')
const [description, descriptionAttrs] = defineField('description', lazyValidation)
const [city, cityAttrs] = defineField('city', lazyValidation)
const [phone, phoneAttrs] = defineField('phone', lazyValidation)

// фото не перевіряється схемою — воно необов'язкове
const photo = ref('')
// щойно створене оголошення (для повідомлення з посиланням)
const created = ref(null)

const onSubmit = handleSubmit(
  (values) => {
    created.value = catalog.addListing({ ...values, image: photo.value })
    resetForm()
    photo.value = ''
    window.scrollTo({ top: 0, behavior: 'smooth' })
  },
  // форма з помилками — ставимо курсор у перше неправильне поле
  async () => {
    await nextTick()
    document.querySelector('.form [aria-invalid="true"]')?.focus()
  },
)

// атрибути доступності для поля з можливою помилкою
function a11y(name) {
  return {
    'aria-invalid': errors.value[name] ? 'true' : undefined,
    'aria-describedby': errors.value[name] ? `${name}-error` : undefined,
  }
}
</script>

<template>
  <div class="container">
    <div class="page-head">
      <h1 class="page-head__title">Нове оголошення</h1>
      <p class="page-head__text">Заповніть форму — і товар з’явиться в магазині.</p>
    </div>

    <div class="create">
      <!-- ===== ФОРМА ===== -->
      <form class="form" novalidate @submit="onSubmit">
        <p v-if="created" class="notice notice--visible" role="status">
          Оголошення «{{ created.title }}» опубліковано. Дякуємо!
          <RouterLink :to="{ name: 'product', params: { id: created.id } }" class="notice__link">
            Переглянути в магазині →
          </RouterLink>
        </p>

        <FormField id="title" label="Назва товару" :error="errors.title">
          <input
            id="title"
            v-model="title"
            v-bind="{ ...titleAttrs, ...a11y('title') }"
            class="input"
            type="text"
            placeholder="Наприклад: Бездротові навушники"
          >
        </FormField>

        <div class="form__row">
          <FormField id="category" label="Категорія" :error="errors.category">
            <select
              id="category"
              v-model="category"
              v-bind="{ ...categoryAttrs, ...a11y('category') }"
              class="input"
            >
              <option value="">Оберіть категорію</option>
              <option v-for="name in CATEGORY_NAMES" :key="name" :value="name">{{ name }}</option>
            </select>
          </FormField>
          <FormField id="price" label="Ціна, ₴" :error="errors.price">
            <input
              id="price"
              v-model="price"
              v-bind="{ ...priceAttrs, ...a11y('price') }"
              class="input"
              type="number"
              min="1"
              step="1"
              inputmode="numeric"
              placeholder="1000"
            >
          </FormField>
        </div>

        <FormField label="Стан товару">
          <div class="choices">
            <label class="choice">
              <input v-model="condition" class="choice__input" type="radio" value="new">
              <span class="choice__box">Новий</span>
            </label>
            <label class="choice">
              <input v-model="condition" class="choice__input" type="radio" value="used">
              <span class="choice__box">Вживаний</span>
            </label>
          </div>
        </FormField>

        <FormField id="description" label="Опис" :error="errors.description">
          <textarea
            id="description"
            v-model="description"
            v-bind="{ ...descriptionAttrs, ...a11y('description') }"
            class="input"
            placeholder="Розкажіть про стан, комплектацію, причину продажу"
          />
        </FormField>

        <FormField label="Фото">
          <PhotoUpload v-model="photo" />
        </FormField>

        <div class="form__row">
          <FormField id="city" label="Місто" :error="errors.city">
            <input
              id="city"
              v-model="city"
              v-bind="{ ...cityAttrs, ...a11y('city') }"
              class="input"
              type="text"
              placeholder="Київ"
              autocomplete="address-level2"
            >
          </FormField>
          <FormField id="phone" label="Телефон" :error="errors.phone">
            <input
              id="phone"
              v-model="phone"
              v-bind="{ ...phoneAttrs, ...a11y('phone') }"
              class="input"
              type="tel"
              placeholder="+380 00 000 00 00"
              autocomplete="tel"
            >
          </FormField>
        </div>

        <button type="submit" class="btn btn--primary" :disabled="isSubmitting">
          Опублікувати оголошення
        </button>
      </form>

      <!-- ===== БІЧНА ПАНЕЛЬ З ПОРАДАМИ ===== -->
      <aside class="aside">
        <h2 class="aside__title">Як продати швидше</h2>
        <p class="aside__item">Робіть чіткі фото при денному світлі.</p>
        <p class="aside__item">Вказуйте реальний стан і дефекти, якщо вони є.</p>
        <p class="aside__item">Порівняйте ціну з подібними оголошеннями в магазині.</p>
        <p class="aside__item">Відповідайте покупцям протягом дня.</p>
        <p v-if="catalog.listings.length" class="aside__item">
          Ваших оголошень на Базарі: <b>{{ catalog.listings.length }}</b>
        </p>
      </aside>
    </div>
  </div>
</template>
