import { z } from 'zod'

// ===== СПІЛЬНІ ПРАВИЛА ДЛЯ ФОРМ =====

// український номер: +380 XX XXX XX XX або 0XX XXX XX XX
// (пробіли, дужки й дефіси користувач може ставити як завгодно)
const PHONE_RE = /^(\+?38)?0\d{9}$/

export const phoneSchema = z
  .string()
  .trim()
  .min(1, 'Вкажіть номер телефону')
  .refine((v) => PHONE_RE.test(v.replace(/[\s()-]/g, '')), 'Формат: +380 XX XXX XX XX')

// коли перевіряти поле: після виходу з нього (blur), а якщо вже є помилка —
// одразу під час набору, щоб користувач бачив, що виправив
export function lazyValidation(state) {
  return {
    validateOnBlur: true,
    validateOnModelUpdate: state.errors.length > 0,
  }
}
