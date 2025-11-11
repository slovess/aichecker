<template>
  <div class="min-h-screen bg-slate-100">
    <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
      <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-6 text-slate-700">
          <span class="px-1 py-1.5 text-sm font-semibold text-grey-600">
            Студенты
          </span>
        </nav>
        <div class="flex items-center gap-4">
          <Link
            :href="route('employee.index')"
            class="border-b-2 border-transparent px-1 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition-colors"
          >
            Профиль
          </Link>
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

    <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:px-8">
      <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-black/5">
        <div class="flex items-center gap-2 mb-4">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a1 1 0 011-1h12a1 1 0 011 1v3a1 1 0 01-.293.707L12 11.414V15a1 1 0 01-.293.707l-2 2A1 1 0 018 17v-5.586L3.293 6.707A1 1 0 013 6V3z" clip-rule="evenodd" /></svg>
          <h2 class="text-lg font-semibold text-slate-800">Фильтры</h2>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-4">
          <div>
            <label for="plan" class="block text-sm font-medium text-slate-600 mb-1">Учебный план</label>
            <select v-model="filterForm.plan" id="plan" class="w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
              <option :value="null">Все учебные планы</option>
              <option v-for="plan in availablePlans" :key="plan" :value="plan">
                {{ plan }}
              </option>
            </select>
          </div>
          <div>
            <label for="group" class="block text-sm font-medium text-slate-600 mb-1">Группа</label>
            <select v-model="filterForm.group" id="group" class="w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
              <option :value="null">Все группы</option>
              <option v-for="group in availableGroups" :key="group" :value="group">
                {{ group }}
              </option>
            </select>
          </div>
          <div>
            <label for="status" class="block text-sm font-medium text-slate-600 mb-1">Статус</label>
            <select v-model="filterForm.status" id="status" class="w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
              <option :value="null">Все статусы</option>
              <option value="approved">Одобрено</option>
              <option value="refinement">Доработка</option>
              <option value="rejected">Отказ</option>
              <option value="new">На проверке</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-600 mb-1">Сортировка</label>
            <button @click="toggleSort" class="flex h-10 w-full items-center justify-between rounded-md border border-slate-300 bg-white px-3 text-left">
              <span class="text-slate-700">А-Я</span>
              <svg class="h-5 w-5 text-slate-400 transition-transform" :class="{'rotate-180': filterForm.sortDirection === 'desc'}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
          </div>
        </div>
      </section>

      <section class="mt-6 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-black/5">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Учебный план</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Группа</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">ФИО</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Тема проекта</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Статус проверки</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Действия</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
              <tr v-for="student in students.data" :key="student.id">
                <td class="px-6 py-4 w-1/4 whitespace-normal text-sm text-slate-700">{{ student.plan }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700">{{ student.group }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">{{ student.fullName }}</td>
                <td class="px-6 py-4 w-1/4 whitespace-normal text-sm text-slate-700">{{ student.project_theme }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm">
                  <span :class="statusClass(student.status.key)" class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full">
                    {{ student.status.name }}
                  </span>
                </td>
                
                <!-- ================= ИСПРАВЛЕННЫЙ БЛОК ================= -->
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <!-- Вариант 1: Если отчет уже существует, показываем ссылку на ПРОСМОТР -->
                  <Link
                    v-if="student.report_id"
                    :href="route('employee.report.show', { report: student.report_id })"
                    class="text-indigo-600 hover:text-indigo-800 flex items-center gap-2"
                  >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z" /><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.022 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" /></svg>
                    <span>Просмотр отчёта</span>
                  </Link>
                  <!-- Вариант 2: Если отчета нет, показываем кнопку для СОЗДАНИЯ -->
                  <Link
                    v-else
                    :href="route('employee.report.createAndShow', { student: student.id })"
                    method="get" as="button" type="button"
                    class="text-green-600 hover:text-green-800 flex items-center gap-2"
                  >
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" /></svg>
                    <span>Создать отчет</span>
                  </Link>
                </td>
                <!-- ================= КОНЕЦ ИСПРАВЛЕННОГО БЛОКА ================= -->

              </tr>
              <tr v-if="students.data.length === 0">
                <td colspan="6" class="text-center py-10 text-slate-500">Студенты не найдены.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { watch } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import { debounce } from 'lodash';

const props = defineProps({
  students: Object,
  filters: Object,
  availablePlans: Array,
  availableGroups: Array,
});

const filterForm = useForm({
  plan: props.filters.plan || null,
  group: props.filters.group || null,
  status: props.filters.status || null,
  sortBy: props.filters.sortBy || 'surname',
  sortDirection: props.filters.sortDirection || 'asc',
});

const statusClass = (statusKey) => ({
  'bg-green-100 text-green-800': statusKey === 'approved',
  'bg-yellow-100 text-yellow-800': statusKey === 'refinement',
  'bg-red-100 text-red-800': statusKey === 'rejected',
  'bg-blue-100 text-blue-800': statusKey === 'new',
}[statusKey] || 'bg-slate-100 text-slate-800');

const toggleSort = () => {
    filterForm.sortDirection = filterForm.sortDirection === 'asc' ? 'desc' : 'asc';
};

watch(filterForm, debounce(() => {
  router.get(route('employee.review'), filterForm.data(), {
    preserveState: true,
    replace: true,
  });
}, 300), { deep: true });

const logout = () => router.post(route('logout'));
</script>