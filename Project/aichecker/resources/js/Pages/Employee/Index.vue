<template>
  <div class="min-h-screen bg-slate-100">
    <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <nav class="flex items-center gap-6 text-slate-700">
          
          <Link
            :href="route('employee.review')"
            class="border-b-2 border-transparent px-1 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition-colors"
          >
            Студенты
          </Link>
        </nav>
        <div class="flex items-center gap-3">
           <span v-if="employee" class="text-sm font-medium text-slate-700">
            {{ employee.fullName }}
          </span>
          <button
            @click="logout"
            type="button"
            class="rounded-md bg-red-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-600"
          >
            Выйти
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl p-4 sm:p-6 md:p-8">
      <section class="rounded-2xl bg-white p-6 shadow-card ring-1 ring-black/5" v-if="employee">
        <h1 class="mb-6 text-xl font-semibold text-slate-800">Информация о сотруднике</h1>

        <div class="grid grid-cols-1 gap-6">
          <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
            <h2 class="mb-3 text-sm font-semibold text-slate-700">Личные данные</h2>
            <p class="text-sm text-slate-700"><span class="font-medium">ФИО:</span> {{ employee.fullName }}</p>
          </div>

          <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
            <h2 class="mb-3 text-sm font-semibold text-slate-700">Роли</h2>
            <ul class="space-y-2">
              <li v-for="role in employee.roles" :key="role" class="flex items-center gap-2 text-slate-700">
                <svg class="h-5 w-5 text-emerald-500" viewBox="0 0 24 24" fill="currentColor">
                  <path d="M9 16.2l-3.5-3.5L4 14.2 9 19l11-11-1.5-1.5z" />
                </svg>
                <span class="text-sm">{{ role }}</span>
              </li>
            </ul>
          </div>
        </div>

        <div class="mt-6 flex justify-end">
          <Link
            :href="route('employee.review')"
            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-md hover:bg-blue-700"
          >
            Перейти к проверке
          </Link>
        </div>
      </section>

      <div v-else class="text-center text-slate-500 py-10">
        Загрузка данных...
      </div>
    </main>
  </div>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';

defineProps({
  employee: Object,
});

const logout = () => router.post(route('logout'));
</script>

<style scoped>
.shadow-card {
  box-shadow: 0 20px 50px rgba(31, 41, 55, 0.18);
}
</style>
