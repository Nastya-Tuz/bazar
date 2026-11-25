<script setup>
import { CATEGORIES } from '@/data/categories'
import { assetUrl } from '@/utils/format'

// декоративна стопка карток у героя — тепер зі справжніми фото товарів
const heroCards = [
  { image: 'img/headphones-400.jpg', title: 'Навушники', price: '1 200 ₴' },
  { image: 'img/bicycle-400.jpg', title: 'Міський велосипед', price: '6 500 ₴' },
  { image: 'img/books-400.jpg', title: 'Набір книг', price: '450 ₴' },
]

const steps = [
  {
    title: 'Створіть оголошення',
    text: 'Додайте фото, опис і ціну в простій формі — це займає кілька хвилин.',
  },
  {
    title: 'Покупці знайдуть вас',
    text: 'Ваш товар з’явиться у магазині поруч з іншими пропозиціями.',
  },
  {
    title: 'Домовтесь про угоду',
    text: 'Покупець напише або зателефонує, і ви обираєте зручний спосіб передачі.',
  },
]
</script>

<template>
  <!-- ===== ГЕРОЙ: опис сайту ===== -->
  <section class="hero">
    <div class="container hero__inner">
      <div class="hero__content">
        <h1 class="hero__title">Купуйте й продавайте речі поруч із вами</h1>
        <p class="hero__text">
          Базар — це майданчик, де кожен може виставити на продаж власний товар або знайти
          потрібну річ за чесною ціною. Без складної реєстрації та прихованих комісій.
        </p>
        <div class="hero__actions">
          <RouterLink to="/shop" class="btn btn--primary">Дивитись товари</RouterLink>
          <RouterLink to="/create" class="btn btn--ghost">Створити оголошення</RouterLink>
        </div>
      </div>

      <!-- декоративна стопка карток -->
      <div class="hero__stack" aria-hidden="true">
        <div v-for="card in heroCards" :key="card.title" class="mini-card">
          <div class="mini-card__icon">
            <img :src="assetUrl(card.image)" alt="" width="56" height="56">
          </div>
          <div>
            <p class="mini-card__title">{{ card.title }}</p>
            <p class="mini-card__price">{{ card.price }}</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== ЯК ЦЕ ПРАЦЮЄ ===== -->
  <section class="section section--white">
    <div class="container">
      <h2 class="section__title">Як це працює</h2>
      <p class="section__lead">Від ідеї до першої угоди — три простих кроки.</p>

      <div class="steps">
        <div v-for="(step, i) in steps" :key="step.title" class="step">
          <div class="step__num">{{ i + 1 }}</div>
          <h3 class="step__title">{{ step.title }}</h3>
          <p class="step__text">{{ step.text }}</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== ЩО МОЖНА ЗНАЙТИ ===== -->
  <section class="section">
    <div class="container">
      <h2 class="section__title">Що можна знайти на Базарі</h2>
      <p class="section__lead">Від техніки до одягу — оберіть категорію, яка вам до душі.</p>

      <!-- кожна категорія веде в магазин з уже вибраним фільтром -->
      <div class="categories">
        <RouterLink
          v-for="cat in CATEGORIES"
          :key="cat.name"
          :to="{ path: '/shop', query: { category: cat.name } }"
          class="category"
        >
          <div class="category__icon">{{ cat.icon }}</div>
          <p class="category__name">{{ cat.name }}</p>
        </RouterLink>
      </div>
    </div>
  </section>

  <!-- ===== ЗАКЛИК ДО ДІЇ ===== -->
  <section class="section">
    <div class="container">
      <div class="cta">
        <h2 class="cta__title">Є річ, якою ви вже не користуєтесь?</h2>
        <p class="cta__text">Дайте їй друге життя — розмістіть оголошення безкоштовно.</p>
        <RouterLink to="/create" class="btn btn--primary">Створити оголошення</RouterLink>
      </div>
    </div>
  </section>
</template>
