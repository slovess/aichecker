<template>
  <div class="min-h-screen bg-slate-100">
    <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:px-8">
      <div v-if="flash.success" class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-700">
        {{ flash.success }}
      </div>
      
      <section class="rounded-xl bg-white p-6 shadow-sm mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ report.title }}</h1>
            <p class="mt-1 text-slate-500">
                Студент: <span class="font-medium text-slate-700">{{ student.fullName }}</span>
            </p>
            <p class="text-slate-500">
                Группа: <span class="font-medium text-slate-700">{{ student.group }}</span>
            </p>
            <p class="text-slate-500">
                Создан: <span class="font-medium text-slate-700">{{ report.created_at }}</span>
            </p>
            <p class="text-slate-500">
                Обновлен: <span class="font-medium text-slate-700">{{ report.updated_at }}</span>
            </p>
        </div>
      </section>

      <section v-if="orderDetails && orderDetails.length" class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-xl font-bold text-slate-800 mb-4">История проверок</h2>
        <div class="border-b border-slate-200">
          <nav class="-mb-px flex space-x-4 overflow-x-auto">
            <button 
              v-for="(detail, index) in orderDetails" 
              :key="detail.id" 
              @click="selectedDetailIndex = index" 
              :class="[
                'whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium',
                selectedDetailIndex === index 
                  ? 'border-blue-500 text-blue-600' 
                  : 'border-transparent text-slate-500 hover:border-slate-300'
              ]"
            >
              Проверка от {{ formatDate(detail.created_at) }}
            </button>
          </nav>
        </div>
        <div v-if="selectedDetail" class="mt-5">
          <div class="flex items-center gap-3">
            <span class="font-medium text-slate-700">Статус:</span>
            <span :class="statusClass(selectedDetail.status)">{{ statusName(selectedDetail.status) }}</span>
          </div>
          
          <!-- Проверка структуры документа -->
          <div v-if="hasStructureAnalysis(selectedDetail)" class="mt-4 rounded-lg border border-slate-200 p-4">
            <h3 class="font-semibold text-slate-800 mb-3">Проверка структуры документа</h3>
            <div class="space-y-3">
              <div v-for="section in getStructureSections(selectedDetail)" :key="section.subsection_id" class="bg-slate-50 rounded-lg p-3">
                <h4 class="font-medium text-slate-700 mb-2">{{ section.subsection_name }}</h4>
                <div class="space-y-2">
                  <div 
                    v-for="criteria in section.criteria" 
                    :key="criteria.criteria_id"
                    class="flex items-start gap-2 text-sm"
                  >
                    <span 
                      :class="[
                        'mt-0.5 flex-shrink-0 w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold',
                        criteria.present ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'
                      ]"
                    >
                      {{ criteria.present ? '✓' : '×' }}
                    </span>
                    <div class="flex-1">
                      <div class="text-slate-800">{{ criteria.text }}</div>
                      <div 
                        v-if="criteria.comment" 
                        class="text-xs mt-1"
                        :class="criteria.present ? 'text-green-600' : 'text-red-600'"
                      >
                        {{ criteria.comment }}
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Ошибки структуры -->
          <div v-if="hasStructureMistakes(selectedDetail)" class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">
            <h3 class="font-semibold text-red-800 mb-2">Найденные ошибки структуры</h3>
            <ul class="list-disc list-inside space-y-1 text-sm text-red-700">
              <li v-for="mistake in getStructureMistakes(selectedDetail)" :key="mistake.id">
                {{ mistake.title }}
              </li>
            </ul>
          </div>

          <!-- Комментарий преподавателя -->
          <div v-if="selectedDetail.remarks" class="mt-4 rounded-lg bg-slate-50 p-4">
            <h3 class="font-semibold text-slate-800">Комментарий преподавателя:</h3>
            <p class="mt-1 text-slate-600 whitespace-pre-wrap">{{ selectedDetail.remarks }}</p>
          </div>

          <!-- Общий анализ AI -->
          <div v-if="hasAiAnalysis(selectedDetail)" class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
            <h3 class="font-semibold text-blue-800 mb-2">Анализ AI (YandexGPT)</h3>
            <div class="text-sm text-blue-700 whitespace-pre-wrap">{{ getAiAnalysis(selectedDetail) }}</div>
          </div>
        </div>
      </section>
      
      <section v-else class="rounded-xl bg-white p-6 shadow-sm text-center">
        <p class="text-slate-500">История проверок пуста. Нажмите "Перейти к проверке", чтобы оставить первый отзыв.</p>
      </section>

<div class="mt-6 flex items-center justify-end gap-4">
    <!-- Кнопка скачивания PDF -->
   <a
    :href="`/employee/reports/${report.id}/pdf`"
    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 disabled:opacity-50"
    target="_blank"
>
    <!-- иконка и текст -->
    Скачать PDF отчет
</a>
    
    <!-- Кнопка перехода к проверке -->
    <button
        @click="startAnalysis"
        :disabled="analyzing"
        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50"
    >
        {{ analyzing ? 'Запуск проверки...' : 'Перейти к проверке' }}
    </button>
    
    <!-- Кнопка назад -->
    <Link 
        :href="route('employee.review')" 
        class="rounded-md bg-white px-4 py-2 text-sm font-semibold text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 hover:bg-slate-50"
    >
        Назад к списку
    </Link>
</div>
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    student: {
        type: Object,
        required: true
    },
    report: {
        type: Object,
        required: true
    },
    orderDetails: {
        type: Array,
        default: () => []
    },
    flash: {
        type: Object,
        default: () => ({})
    },
    mistakes: {
        type: Array,
        default: () => []
    }
});

const selectedDetailIndex = ref(0);

onMounted(() => {
    if (props.orderDetails && props.orderDetails.length > 0) {
        selectedDetailIndex.value = props.orderDetails.length - 1;
    }
});

const selectedDetail = computed(() => {
    return props.orderDetails && props.orderDetails.length > 0 
        ? props.orderDetails[selectedDetailIndex.value] 
        : null;
});

const analyzing = ref(false);

const startAnalysis = () => {
  if (analyzing.value) return;
  analyzing.value = true;

  router.post(route('employee.report.check.analyze', { report: props.report.id }), {}, {
    onFinish: () => analyzing.value = false
  });
};

// Проверяем наличие анализа структуры в orderDetail
const hasStructureAnalysis = (detail) => {
  if (!detail.analysis_result) return false;
  try {
    const analysis = typeof detail.analysis_result === 'string' 
      ? JSON.parse(detail.analysis_result)
      : detail.analysis_result;
    return analysis.structure_check && Array.isArray(analysis.structure_check);
  } catch {
    return false;
  }
};

// Получаем секции структуры
const getStructureSections = (detail) => {
  if (!hasStructureAnalysis(detail)) return [];
  
  try {
    const analysis = typeof detail.analysis_result === 'string' 
      ? JSON.parse(detail.analysis_result)
      : detail.analysis_result;
    
    // Группируем критерии по подразделам
    const sectionsMap = {};
    
    if (analysis.structure_check && Array.isArray(analysis.structure_check)) {
      analysis.structure_check.forEach(item => {
        if (!sectionsMap[item.subsection_id]) {
          sectionsMap[item.subsection_id] = {
            subsection_id: item.subsection_id,
            subsection_name: `Раздел ${item.subsection_id}`,
            criteria: []
          };
        }
        sectionsMap[item.subsection_id].criteria.push({
          criteria_id: item.criteria_id,
          text: item.text || `Критерий ${item.criteria_id}`,
          present: item.present,
          comment: item.comment
        });
      });
    }
    
    return Object.values(sectionsMap);
  } catch {
    return [];
  }
};

// Проверяем наличие ошибок структуры
const hasStructureMistakes = (detail) => {
  if (!props.mistakes || !props.mistakes.length) return false;
  
  // Фильтруем ошибки, относящиеся к текущей проверке
  const detailMistakes = props.mistakes.filter(mistake => 
    mistake.created_at >= detail.created_at && 
    (!detail.updated_at || mistake.created_at <= detail.updated_at)
  );
  
  return detailMistakes.length > 0;
};

// Получаем ошибки структуры для текущей проверки
const getStructureMistakes = (detail) => {
  if (!props.mistakes || !props.mistakes.length) return [];
  
  return props.mistakes.filter(mistake => 
    mistake.created_at >= detail.created_at && 
    (!detail.updated_at || mistake.created_at <= detail.updated_at)
  );
};

// Проверяем наличие анализа AI
const hasAiAnalysis = (detail) => {
  if (!detail.analysis_result) return false;
  try {
    const analysis = typeof detail.analysis_result === 'string' 
      ? JSON.parse(detail.analysis_result)
      : detail.analysis_result;
    return analysis.ai && typeof analysis.ai === 'string';
  } catch {
    return false;
  }
};

// Получаем анализ AI
const getAiAnalysis = (detail) => {
  if (!hasAiAnalysis(detail)) return '';
  
  try {
    const analysis = typeof detail.analysis_result === 'string' 
      ? JSON.parse(detail.analysis_result)
      : detail.analysis_result;
    return analysis.ai;
  } catch {
    return '';
  }
};

// Функция форматирования даты для Иркутского времени
const formatDate = (dateString) => {
    if (!dateString) return 'Не указано';
    
    try {
        // Если дата уже отформатирована на бэкенде
        if (typeof dateString === 'string' && dateString.includes('.')) {
            return dateString;
        }
        
        // Создаем дату и устанавливаем Иркутский часовой пояс
        const date = new Date(dateString);
        
        // Проверяем, что дата валидна
        if (isNaN(date.getTime())) {
            return 'Неверный формат даты';
        }
        
        // Форматируем для Иркутска (UTC+8)
        return date.toLocaleDateString('ru-RU', {
            timeZone: 'Asia/Irkutsk',
            day: '2-digit',
            month: '2-digit', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        }) + ' (Ирк)';
        
    } catch (error) {
        console.error('Date formatting error:', error);
        return 'Ошибка даты';
    }
};

const statusMap = {
    approved: { 
        name: 'Одобрено', 
        class: 'px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800' 
    },
    refinement: { 
        name: 'Доработка', 
        class: 'px-3 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800' 
    },
    rejected: { 
        name: 'Отказ', 
        class: 'px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800' 
    },
    new: {
        name: 'На проверке',
        class: 'px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800'
    }
};

const statusName = (key) => statusMap[key]?.name || 'Неизвестно';
const statusClass = (key) => statusMap[key]?.class || 'px-3 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800';
</script>