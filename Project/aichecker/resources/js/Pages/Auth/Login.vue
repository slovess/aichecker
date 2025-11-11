<template>
  <div class="min-h-screen bg-[#E9F0FF] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <div class="rounded-2xl bg-white p-8 ring-1 ring-black/5">
        <div class="flex flex-col items-center">
          <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-brand text-white">
            <!-- Lock icon -->
            <svg viewBox="0 0 24 24" class="h-8 w-8" fill="currentColor">
              <path d="M12 2a5 5 0 00-5 5v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7a5 5 0 00-5-5zm-3 8V7a3 3 0 116 0v3H9z"/>
            </svg>
          </div>
          <h1 class="mb-6 text-xl font-semibold text-slate-800">Вход в систему</h1>
        </div>

        <form @submit.prevent="onSubmit" class="space-y-4" autocomplete="on">
          <!-- Логин -->
          <div>
            <label class="mb-1 block text-sm text-slate-600">Логин</label>
            <input
              v-model.trim="form.login"
              type="text"
              required
              class="input-base"
              placeholder="Введите логин"
              autocomplete="username"
            />
            <p v-if="errors.login" class="text-red-500 text-sm mt-1">{{ errors.login }}</p>
          </div>

          <!-- Пароль -->
          <div>
            <label class="mb-1 block text-sm text-slate-600">Пароль</label>
            <input
              v-model="form.password"
              type="password"
              required
              class="input-base"
              placeholder="Введите пароль"
              autocomplete="current-password"
            />
            <p v-if="errors.password" class="text-red-500 text-sm mt-1">{{ errors.password }}</p>
          </div>

          <!-- Кнопка Войти -->
          <button type="submit" class="btn-primary" :disabled="loading">
            <span v-if="!loading">Войти</span>
            <svg v-else class="h-5 w-5 animate-spin text-white" viewBox="0 0 50 50">
              <circle class="opacity-30" cx="25" cy="25" r="20" stroke="currentColor" stroke-width="5" fill="none"/>
              <circle cx="25" cy="25" r="20" stroke="currentColor" stroke-width="5" fill="none" stroke-dasharray="100" stroke-dashoffset="75"/>
            </svg>
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()
const errors = reactive(page.props.errors || {})

const form = reactive({ login: '', password: '' })
const loading = ref(false)

const onSubmit = () => {
  console.log('Form submitted', form)
  loading.value = true

  router.post('/login', form, {
    onSuccess: (page) => {
      console.log('Login successful, page:', page)
      console.log('Redirecting to:', page.url)
    },
    onError: (serverErrors) => {
      console.log('Server errors:', serverErrors)
      Object.assign(errors, serverErrors)
    },
    onFinish: () => {
      console.log('Request finished')
      loading.value = false
      // Если сервер сделал редирект, Inertia автоматически перенаправит
    }
  })
}
</script>

<style scoped>
.input-base {
  @apply block w-full rounded-lg bg-slate-100/70 text-slate-800 placeholder:text-slate-400 border border-slate-200 focus:outline-none transition h-11 px-3;
}
.btn-primary {
  @apply mt-2 inline-flex w-full items-center justify-center rounded-lg bg-brand px-5 py-3 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-60 disabled:cursor-not-allowed transition;
}
</style>

