<script setup>
import { ref } from 'vue'
import { CATEGORY_NAMES } from '@/data/categories'

const sent = ref(false)

// поки що, як і в першій лабі, лише показуємо повідомлення
function onSubmit(e) {
  sent.value = true
  e.target.reset()
  window.scrollTo({ top: 0, behavior: 'smooth' })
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
      <form class="form" @submit.prevent="onSubmit">
        <p class="notice" :class="{ 'notice--visible': sent }">Оголошення збережено. Дякуємо!</p>

        <div class="field">
          <label class="field__label" for="title">Назва товару</label>
          <input
            id="title"
            class="input"
            type="text"
            name="title"
            placeholder="Наприклад: Бездротові навушники"
            required
          >
        </div>

        <div class="form__row">
          <div class="field">
            <label class="field__label" for="category">Категорія</label>
            <select id="category" class="input" name="category" required>
              <option value="">Оберіть категорію</option>
              <option v-for="name in CATEGORY_NAMES" :key="name">{{ name }}</option>
            </select>
          </div>
          <div class="field">
            <label class="field__label" for="price">Ціна, ₴</label>
            <input
              id="price"
              class="input"
              type="number"
              name="price"
              min="0"
              placeholder="1000"
              required
            >
          </div>
        </div>

        <div class="field">
          <span class="field__label">Стан товару</span>
          <div class="choices">
            <label class="choice">
              <input class="choice__input" type="radio" name="condition" value="new" checked>
              <span class="choice__box">Новий</span>
            </label>
            <label class="choice">
              <input class="choice__input" type="radio" name="condition" value="used">
              <span class="choice__box">Вживаний</span>
            </label>
          </div>
        </div>

        <div class="field">
          <label class="field__label" for="description">Опис</label>
          <textarea
            id="description"
            class="input"
            name="description"
            placeholder="Розкажіть про стан, комплектацію, причину продажу"
            required
          />
        </div>

        <div class="field">
          <span class="field__label">Фото</span>
          <div class="upload">
            Додайте до 5 фотографій товару
            <input type="file" name="photos" accept="image/*" multiple>
          </div>
        </div>

        <div class="form__row">
          <div class="field">
            <label class="field__label" for="city">Місто</label>
            <input id="city" class="input" type="text" name="city" placeholder="Київ" required>
          </div>
          <div class="field">
            <label class="field__label" for="phone">Телефон</label>
            <input
              id="phone"
              class="input"
              type="tel"
              name="phone"
              placeholder="+380 00 000 00 00"
              required
            >
          </div>
        </div>

        <button type="submit" class="btn btn--primary">Опублікувати оголошення</button>
      </form>

      <!-- ===== БІЧНА ПАНЕЛЬ З ПОРАДАМИ ===== -->
      <aside class="aside">
        <h2 class="aside__title">Як продати швидше</h2>
        <p class="aside__item">Робіть чіткі фото при денному світлі.</p>
        <p class="aside__item">Вказуйте реальний стан і дефекти, якщо вони є.</p>
        <p class="aside__item">Порівняйте ціну з подібними оголошеннями в магазині.</p>
        <p class="aside__item">Відповідайте покупцям протягом дня.</p>
      </aside>
    </div>
  </div>
</template>
