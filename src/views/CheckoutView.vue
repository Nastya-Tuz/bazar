<script setup>
import { ref, computed, nextTick } from 'vue'
import { useForm } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import { z } from 'zod'
import { apiPost } from '@/api'
import { useCartStore } from '@/stores/cart'
import { formatPrice } from '@/utils/format'
import { phoneSchema, lazyValidation } from '@/utils/validation'
import { celebrate } from '@/utils/confetti'
import CartSummary from '@/components/CartSummary.vue'
import EmptyState from '@/components/EmptyState.vue'
import FormField from '@/components/FormField.vue'

const cart = useCartStore()

const DELIVERY = [
  { value: 'nova', label: 'Нова пошта' },
  { value: 'courier', label: 'Кур’єр' },
  { value: 'pickup', label: 'Самовивіз' },
]

const PAYMENT = [
  { value: 'cash', label: 'Готівкою при отриманні' },
  { value: 'card', label: 'Карткою при отриманні' },
]

// ===== ПРАВИЛА ПЕРЕВІРКИ (zod) =====
const schema = toTypedSchema(
  z
    .object({
      name: z
        .string()
        .trim()
        .min(1, 'Вкажіть ім’я та прізвище')
        .refine((v) => v.split(/\s+/).length >= 2, 'Вкажіть і ім’я, і прізвище'),
      phone: phoneSchema,
      email: z.string().trim().min(1, 'Вкажіть email').email('Перевірте email, напр. name@mail.com'),
      delivery: z.enum(['nova', 'courier', 'pickup']),
      city: z.string().trim(),
      address: z.string().trim(),
      payment: z.enum(['cash', 'card']),
      comment: z.string().trim().max(300, 'Коментар — не довше 300 символів'),
      agree: z.boolean(),
    })
    // правила, що залежать від кількох полів одразу
    .superRefine((v, ctx) => {
      if (v.delivery !== 'pickup') {
        if (v.city.length < 2) {
          ctx.addIssue({ code: 'custom', path: ['city'], message: 'Вкажіть місто доставки' })
        }
        if (!v.address) {
          ctx.addIssue({
            code: 'custom',
            path: ['address'],
            message:
              v.delivery === 'nova' ? 'Вкажіть номер відділення' : 'Вкажіть адресу доставки',
          })
        }
      }
      if (!v.agree) {
        ctx.addIssue({ code: 'custom', path: ['agree'], message: 'Потрібна ваша згода' })
      }
    }),
)

const { defineField, errors, values, handleSubmit, setErrors, isSubmitting } = useForm({
  validationSchema: schema,
  initialValues: {
    name: '',
    phone: '',
    email: '',
    delivery: 'nova',
    city: '',
    address: '',
    payment: 'cash',
    comment: '',
    agree: false,
  },
})

const [name, nameAttrs] = defineField('name', lazyValidation)
const [phone, phoneAttrs] = defineField('phone', lazyValidation)
const [email, emailAttrs] = defineField('email', lazyValidation)
const [delivery] = defineField('delivery')
const [city, cityAttrs] = defineField('city', lazyValidation)
const [address, addressAttrs] = defineField('address', lazyValidation)
const [payment] = defineField('payment')
const [comment, commentAttrs] = defineField('comment', lazyValidation)
const [agree] = defineField('agree')

// підпис і підказка поля адреси залежать від способу доставки
const addressLabel = computed(() =>
  values.delivery === 'nova' ? 'Відділення Нової пошти' : 'Адреса доставки',
)
const addressPlaceholder = computed(() =>
  values.delivery === 'nova' ? 'Відділення №12' : 'вул. Хрещатик, 1, кв. 5',
)

// оформлене замовлення (після нього показуємо подяку замість форми)
const order = ref(null)

// помилка, що не належить жодному полю (кошик, промокод, немає зв'язку)
const formError = ref('')

async function focusFirstError() {
  await nextTick()
  document.querySelector('.form [aria-invalid="true"]')?.focus()
}

// сервер не прийняв замовлення: помилки полів — біля полів, решта — над кнопкою
function showServerError(e) {
  if (e.status !== 422 || !e.data?.errors) {
    formError.value = 'Не вдалося надіслати замовлення. Кошик збережено — спробуйте ще раз.'
    return
  }
  const { customer, items, promo, ...fields } = e.data.errors
  setErrors({ ...fields, ...(customer && { name: customer }) })
  formError.value = [items, promo].filter(Boolean).join('. ')
  focusFirstError()
}

const onSubmit = handleSubmit(
  async (data) => {
    formError.value = ''
    let saved
    try {
      // надсилаємо лише id і кількість: ціни, знижку й суму сервер рахує сам, з бази
      saved = await apiPost('/orders', {
        customer: data.name,
        phone: data.phone,
        email: data.email,
        delivery: data.delivery,
        city: data.city,
        address: data.address,
        payment: data.payment,
        comment: data.comment,
        items: cart.items.map(({ id, qty }) => ({ id, qty })),
        promo: cart.promoCode,
      })
    } catch (e) {
      showServerError(e)
      return
    }

    order.value = {
      number: saved.id,
      name: data.name.split(/\s+/)[0],
      total: saved.total,
    }
    cart.clear()
    window.scrollTo({ top: 0, behavior: 'smooth' })
    // святковий залп конфеті на екрані подяки
    celebrate()
  },
  focusFirstError,
)

function a11y(field) {
  return {
    'aria-invalid': errors.value[field] ? 'true' : undefined,
    'aria-describedby': errors.value[field] ? `${field}-error` : undefined,
  }
}
</script>

<template>
  <div class="container">
    <div class="page-head">
      <RouterLink v-if="!order" to="/cart" class="back-link">← Назад до кошика</RouterLink>
      <h1 class="page-head__title">Оформлення замовлення</h1>
    </div>

    <!-- замовлення прийнято -->
    <EmptyState
      v-if="order"
      icon="✅"
      :title="`Дякуємо, ${order.name}! Замовлення № ${order.number} прийнято`"
      :text="`Сума до сплати — ${formatPrice(order.total)}. Це навчальний проєкт: замовлення збережено в базі, але товар ніхто не надішле.`"
    >
      <RouterLink to="/shop" class="btn btn--primary">Повернутися до магазину</RouterLink>
    </EmptyState>

    <!-- кошик порожній — оформлювати нічого -->
    <EmptyState
      v-else-if="cart.isEmpty"
      icon="🛒"
      title="Кошик порожній"
      text="Щоб оформити замовлення, спершу додайте товари з магазину."
    >
      <RouterLink to="/shop" class="btn btn--primary">Перейти до магазину</RouterLink>
    </EmptyState>

    <div v-else class="checkout">
      <!-- ===== ФОРМА ОФОРМЛЕННЯ ===== -->
      <form class="form" novalidate @submit="onSubmit">
        <h2 class="form__title">Контактні дані</h2>
        <FormField id="name" label="Ім’я та прізвище" :error="errors.name">
          <input
            id="name"
            v-model="name"
            v-bind="{ ...nameAttrs, ...a11y('name') }"
            class="input"
            type="text"
            placeholder="Олена Коваленко"
            autocomplete="name"
          >
        </FormField>
        <div class="form__row">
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
          <FormField id="email" label="Email" :error="errors.email">
            <input
              id="email"
              v-model="email"
              v-bind="{ ...emailAttrs, ...a11y('email') }"
              class="input"
              type="email"
              placeholder="name@mail.com"
              autocomplete="email"
            >
          </FormField>
        </div>

        <h2 class="form__title">Доставка</h2>
        <FormField label="Спосіб доставки">
          <div class="choices">
            <label v-for="opt in DELIVERY" :key="opt.value" class="choice">
              <input v-model="delivery" class="choice__input" type="radio" :value="opt.value">
              <span class="choice__box">{{ opt.label }}</span>
            </label>
          </div>
        </FormField>

        <div v-if="delivery !== 'pickup'" class="form__row">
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
          <FormField id="address" :label="addressLabel" :error="errors.address">
            <input
              id="address"
              v-model="address"
              v-bind="{ ...addressAttrs, ...a11y('address') }"
              class="input"
              type="text"
              :placeholder="addressPlaceholder"
            >
          </FormField>
        </div>
        <p v-else class="form__note">
          Адресу продавця надішлемо в SMS після підтвердження замовлення.
        </p>

        <h2 class="form__title">Оплата</h2>
        <FormField label="Спосіб оплати">
          <div class="choices">
            <label v-for="opt in PAYMENT" :key="opt.value" class="choice">
              <input v-model="payment" class="choice__input" type="radio" :value="opt.value">
              <span class="choice__box">{{ opt.label }}</span>
            </label>
          </div>
        </FormField>

        <FormField
          id="comment"
          label="Коментар до замовлення"
          :error="errors.comment"
          hint="Необов’язково"
        >
          <textarea
            id="comment"
            v-model="comment"
            v-bind="{ ...commentAttrs, ...a11y('comment') }"
            class="input input--short"
            placeholder="Зручний час для дзвінка, побажання до пакування…"
          />
        </FormField>

        <div class="field" :class="{ 'field--invalid': errors.agree }">
          <label class="check">
            <input
              id="agree"
              v-model="agree"
              class="check__input"
              type="checkbox"
              v-bind="a11y('agree')"
            >
            <span>Погоджуюся з умовами Базару та обробкою персональних даних</span>
          </label>
          <p v-if="errors.agree" id="agree-error" class="field__error">{{ errors.agree }}</p>
        </div>

        <p class="form__note">
          Це навчальний проєкт: дані форми зберігаються в базі сайту, тож справжні телефон і адресу
          краще не вказувати.
        </p>
        <p v-if="formError" class="field__error" role="alert">{{ formError }}</p>

        <button type="submit" class="btn btn--primary" :disabled="isSubmitting">
          <template v-if="isSubmitting">Надсилаємо…</template>
          <template v-else>Підтвердити замовлення на {{ formatPrice(cart.total) }}</template>
        </button>
      </form>

      <!-- ===== ВАШЕ ЗАМОВЛЕННЯ ===== -->
      <CartSummary
        title="Ваше замовлення"
        :count="cart.count"
        :subtotal="cart.subtotal"
        :discount="cart.discount"
        :promo-code="cart.promoCode"
        :total="cart.total"
      >
        <template #items>
          <ul class="order-list">
            <li v-for="item in cart.items" :key="item.id" class="order-list__item">
              <span>{{ item.title }} <span class="order-list__qty">× {{ item.qty }}</span></span>
              <b>{{ formatPrice(item.price * item.qty) }}</b>
            </li>
          </ul>
        </template>
        <RouterLink to="/cart" class="summary__clear">Змінити товари чи промокод</RouterLink>
      </CartSummary>
    </div>
  </div>
</template>
