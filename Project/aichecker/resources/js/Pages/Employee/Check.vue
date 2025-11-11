<template>
  <div class="flex h-screen flex-col bg-slate-100">
    <main class="flex flex-1 overflow-hidden">
      <!-- Область документа -->
      <div class="flex-1 flex flex-col overflow-auto p-4 sm:p-6 lg:p-8">
        <!-- Заголовок и управление -->
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-slate-800">Документ из GitLab</h2>
          <div class="flex gap-2">
            <a 
              :href="downloadUrl || `/employee/reports/${report?.id}/document/download`" 
              class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm flex items-center gap-2"
              @click.prevent="downloadFile"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
              Скачать DOCX из GitLab
            </a>
          </div>
        </div>

        <!-- Информация о документе -->
        <div class="flex-1 rounded-lg border border-slate-200 bg-white overflow-auto p-8">
          <div class="text-center">
            <div v-if="display || displayedError">
              <h3 class="text-xl font-semibold text-slate-700 mb-2">Результаты автоматического анализа</h3>

              <div v-if="displayedError" class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                {{ displayedError }}
              </div>

              <div class="mt-4 text-left space-y-4 max-w-4xl mx-auto max-h-[60vh] overflow-auto p-2">
                <!-- Информация о работе -->
                <section class="bg-slate-50 p-3 rounded">
                  <div v-if="display?.title" class="bg-white p-3 rounded space-y-4">
                    <!-- Основная информация -->
                    <div>
                      <h4 class="font-medium text-base text-slate-900 mb-3">Курсовой проект</h4>
                      <div class="space-y-2">
                        <div v-if="display.title.student_name" class="text-sm">
                          <strong>Выполнил:</strong>
                          <span class="ml-2 text-slate-700">{{ display.title.student_name }}</span>
                        </div>
                        <div v-if="display.title.topic" class="text-sm">
                          <strong>Тема:</strong>
                          <span class="ml-2 text-slate-700">{{ display.title.topic }}</span>
                        </div>
                      </div>
                    </div>

                    <!-- Результаты проверки титульного листа -->
                    <div v-if="display.title_validation?.roles" class="border-t border-slate-100 pt-3">
                      <div v-if="isTitlePageValid" class="flex items-start gap-2">
                        <div class="text-green-500 mt-0.5">✓</div>
                        <div class="text-sm text-slate-600">
                          Титульный лист соответствует требованиям оформления. Присутствуют все необходимые элементы: данные студента, тема работы, ФИО руководителя.
                        </div>
                      </div>
                      <div v-else class="flex items-start gap-2">
                        <div class="text-red-500 mt-0.5">⚠</div>
                        <div class="text-sm text-slate-600">
                          Обнаружены проблемы в оформлении титульного листа. Проверьте наличие всех необходимых элементов.
                        </div>
                      </div>
                    </div>
                  </div>
                </section>

                <!-- Проверка структуры документа -->
                <section class="bg-slate-50 p-3 rounded">
                  <h4 class="font-semibold mb-2">Проверка структуры документа</h4>
                  
                  <!-- Статус проверки -->
                  <div class="mb-4 p-3 bg-blue-50 rounded">
                    <div class="flex items-center gap-2 text-sm text-blue-700">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                      </svg>
                      <span>Проверка основана на точном поиске заголовков разделов в документе</span>
                    </div>
                  </div>

                  <div v-if="structuredCriteria.length" class="space-y-4">
                    <div v-for="section in structuredCriteria" :key="section.subsection_id" class="bg-white p-4 rounded-lg border">
                      <h5 class="font-semibold text-slate-800 mb-3 text-lg">{{ section.subsection_name }}</h5>
                      <div class="space-y-3">
                        <div v-for="criteria in section.criteria" :key="criteria.criteria_id" 
                             class="flex items-start gap-3 p-2 rounded hover:bg-slate-50">
                          <span :class="[
                            criteria.present ? 'text-green-500 bg-green-50' : 'text-red-500 bg-red-50',
                            'mt-1 flex-shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-sm font-bold'
                          ]">
                            {{ criteria.present ? '✓' : '×' }}
                          </span>
                          <div class="flex-1 min-w-0">
                            <div class="font-medium text-slate-900 text-sm leading-relaxed">{{ criteria.text }}</div>
                            <div class="text-slate-600 text-xs mt-1" :class="criteria.present ? 'text-green-600' : 'text-red-600'">
                              {{ criteria.comment }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div v-else class="text-center py-8">
                    <div class="text-slate-400 text-lg mb-2">📄</div>
                    <div class="text-slate-500 text-sm">
                      <div v-if="display?.structured_criteria === undefined">Анализ структуры не выполнен</div>
                      <div v-else>Нет данных для отображения</div>
                    </div>
                  </div>
                </section>

                <!-- Оценка титульного листа -->
                <section class="bg-slate-50 p-3 rounded">
                  <h4 class="font-semibold mb-2">Проверка титульного листа</h4>
                  <div v-if="display?.title_validation">
                    <!-- Роли и подписи -->
                    <div v-if="display.title_validation.roles" class="mb-4">
                      <div class="font-medium text-slate-800 mb-2">Роли и подписи:</div>
                      <div class="space-y-2 pl-4">
                        <!-- Заведующий кафедрой -->
                        <div v-if="display.title_validation.roles.chair" class="text-sm">
                          <div class="flex items-center">
                            <span class="text-green-500 mr-2">✓</span>
                            <span class="font-medium">Руководитель ВЦК:</span>
                          </div>
                          <div class="pl-6 text-slate-600">
                            <div>ФИО: {{ display.title_validation.roles.chair.name }}</div>
                            <div>Строка подписи: {{ display.title_validation.roles.chair.signature_line ? 'Присутствует' : 'Отсутствует' }}</div>
                          </div>
                        </div>
                        <!-- Руководитель -->
                        <div v-if="display.title_validation.roles.leader" class="text-sm">
                          <div class="flex items-center">
                            <span class="text-green-500 mr-2">✓</span>
                            <span class="font-medium">Руководитель:</span>
                          </div>
                          <div class="pl-6 text-slate-600">
                            <div>ФИО: {{ display.title_validation.roles.leader.name }}</div>
                            <div>Строка подписи: {{ display.title_validation.roles.leader.signature_line ? 'Присутствует' : 'Отсутствует' }}</div>
                          </div>
                        </div>
                        <!-- Студент -->
                        <div v-if="display.title_validation.roles.student" class="text-sm">
                          <div class="flex items-center">
                            <span class="text-green-500 mr-2">✓</span>
                            <span class="font-medium">Студент:</span>
                          </div>
                          <div class="pl-6 text-slate-600">
                            <div>ФИО: {{ display.title_validation.roles.student.name }}</div>
                            <div>Строка подписи: {{ display.title_validation.roles.student.signature_line ? 'Присутствует' : 'Отсутствует' }}</div>
                          </div>
                        </div>
                      </div>
                    </div>
                    
                    <!-- Остальные параметры титульного листа -->
                    <div class="space-y-2">
                      <div v-for="(val, key) in titlepageEntries" :key="key" class="text-sm">
                        <strong>{{ prettifyTitleKey(key) }}:</strong>
                        <span class="ml-2" :class="{ 'text-green-600': val === true, 'text-red-600': val === false }">
                          {{ formatTitleValue(val) }}
                        </span>
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-sm text-slate-600">Нет результатов проверки титульного листа.</div>
                </section>

                <!-- Оглавление -->
          <section class="bg-slate-50 p-3 rounded">
  <h4 class="font-semibold mb-2">Оглавление</h4>
  <div v-if="display?.toc">
    <div class="text-sm text-slate-700 mb-3">
      <strong>Наличие оглавления:</strong> 
      <span :class="display.toc.present ? 'text-green-600 font-medium' : 'text-red-600 font-medium'">
        {{ display.toc.present ? 'Обнаружено' : 'Не обнаружено' }}
      </span>
    </div>
    
    <div v-if="display.toc.items?.length" class="mb-4">
      <div class="text-sm font-medium text-slate-700 mb-2">Распознанные разделы:</div>
      <div class="bg-white rounded border border-slate-200 p-3 max-h-48 overflow-y-auto">
        <ul class="space-y-1 text-sm text-slate-700">
          <li v-for="(item, idx) in display.toc.items" :key="idx" class="flex items-start gap-2 py-1 border-b border-slate-100 last:border-b-0">
            <span class="text-green-500 mt-0.5 flex-shrink-0">•</span>
            <span>{{ item }}</span>
          </li>
        </ul>
      </div>
    </div>

    <div v-else-if="display.toc.present" class="mb-4">
      <div class="text-sm text-amber-700 bg-amber-50 p-3 rounded border border-amber-200">
        Оглавление обнаружено, но не удалось распознать отдельные разделы
      </div>
    </div>

    <div v-if="display.toc_analysis?.messages?.length" class="mt-4">
      <div class="text-sm font-medium text-slate-700 mb-2">Результаты проверки структуры:</div>
      <ul class="list-none space-y-2">
        <li v-for="(msg, idx) in display.toc_analysis.messages" :key="idx" 
            class="text-sm px-3 py-2 rounded-lg border"
            :class="getTocMessageClass(msg)">
          <div class="flex items-center gap-2">
            <span :class="getTocMessageIcon(msg)"></span>
            <span>{{ msg }}</span>
          </div>
        </li>
      </ul>
    </div>
  </div>
  
  <div v-else class="text-center py-6">
    <div class="text-slate-400 text-4xl mb-2">📑</div>
    <div class="text-slate-500 text-sm">
      Информация об оглавлении отсутствует
    </div>
  </div>
</section>

                <!-- Ответ AI -->
                <section class="bg-slate-50 p-3 rounded">
                  <h4 class="font-semibold mb-2">Анализ документа (YandexGPT)</h4>
                  <div v-if="parsedAi" class="space-y-4">
                    <div v-if="typeof parsedAi === 'string'" class="text-sm text-slate-700 whitespace-pre-wrap bg-white p-3 rounded">
                      {{ parsedAi }}
                    </div>

                    <div v-else-if="isObject(parsedAi)" class="space-y-4">
                      <div class="text-sm bg-white p-3 rounded mb-3">
                        <div class="font-medium text-slate-900 mb-1">Тип документа:</div>
                        <div :class="{
                          'text-green-700': parsedAi.document_type === 'Пояснительная записка',
                          'text-amber-700': parsedAi.document_type === 'Техническое задание',
                          'text-red-700': parsedAi.document_type === 'Неопределен'
                        }">
                          {{ parsedAi.document_type || 'Не определен' }}
                        </div>
                      </div>

                      <div v-if="parsedAi.description" class="text-sm text-slate-700 bg-white p-3 rounded mb-3">
                        <div class="font-medium text-slate-900 mb-1">Описание документа:</div>
                        {{ parsedAi.description }}
                      </div>

                      <div v-if="parsedAi.issues?.length" class="bg-white p-3 rounded">
                        <div class="font-medium text-sm text-slate-900 mb-2">Замечания:</div>
                        <ul class="list-none space-y-2">
                          <li v-for="(item, idx) in parsedAi.issues" :key="idx"
                              class="text-sm flex gap-2 items-start">
                            <span class="text-red-500 flex-shrink-0 mt-1">●</span>
                            <span class="text-slate-700">{{ item }}</span>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>
                  <div v-else class="text-sm text-slate-600">
                    Анализ документа не выполнен
                  </div>
                </section>
              </div>
            </div>

            <div v-else>
              <div class="text-blue-500 text-6xl mb-4">📄</div>
              <h3 class="text-xl font-semibold text-slate-700 mb-2">Документ готов к скачиванию</h3>
              <p class="text-slate-500 mb-6">
                Нажмите кнопку "Скачать DOCX из GitLab" для загрузки документа напрямую из репозитория.
              </p>
              <div class="text-left bg-blue-50 p-4 rounded-lg mb-4 max-w-md mx-auto">
                <p class="text-sm"><strong>Студент:</strong> {{ student?.fullName }}</p>
                <p class="text-sm"><strong>Логин:</strong> {{ student?.login }}</p>
                <p class="text-sm"><strong>Репозиторий:</strong><br>https://gitlab.irkat.ru/{{ student?.login }}/kp_v.02.git</p>
              </div>
              <a 
                :href="`https://gitlab.irkat.ru/${student?.login}/kp_v.02`" 
                target="_blank"
                class="inline-block bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded"
              >
                Открыть репозиторий в GitLab
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Панель проверки -->
      <aside class="w-full max-w-md flex-shrink-0 overflow-y-auto border-l border-slate-200 bg-white p-6">
        <div class="pb-6">
          <h1 class="text-xl font-bold text-slate-900">{{ report.title }}</h1>
          <p class="mt-1 text-slate-500">
            Студент: <span class="font-medium text-slate-700">{{ student?.fullName }}</span>
          </p>
          <p class="text-slate-500">
            Группа: <span class="font-medium text-slate-700">{{ student?.group }}</span>
          </p>
          <p class="text-slate-500">
            Логин GitLab: <span class="font-medium text-slate-700">{{ student?.login }}</span>
          </p>
          <div class="mt-2 p-2 bg-slate-50 rounded">
            <p class="text-xs text-slate-600">
              Репозиторий:<br>
              https://gitlab.irkat.ru/{{ student?.login }}/kp_v.02.git
            </p>
          </div>
        </div>

        <form @submit.prevent="submitReview" class="border-t border-slate-200 pt-6">
          <h2 class="text-xl font-bold text-slate-800 mb-4">Вердикт преподавателя</h2>
          
          <div class="mb-4">
            <label for="status" class="block text-sm font-medium text-slate-700">Статус проверки</label>
            <select v-model="form.status" id="status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
              <option value="refinement">Отправить на доработку</option>
              <option value="approved">Одобрено</option>
              <option value="rejected">Отказать</option>
            </select>
            <div v-if="form.errors.status" class="text-sm text-red-600 mt-1">{{ form.errors.status }}</div>
          </div>

          <div class="mb-4">
            <label for="remarks" class="block text-sm font-medium text-slate-700">Комментарий</label>
            <textarea 
              v-model="form.remarks" 
              id="remarks" 
              rows="6" 
              class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" 
              placeholder="Опишите результаты проверки, укажите на ошибки и дайте рекомендации..."
            ></textarea>
            <div v-if="form.errors.remarks" class="text-sm text-red-600 mt-1">{{ form.errors.remarks }}</div>
          </div>

          <!-- Скрытое поле для передачи результатов проверки структуры -->
          <input type="hidden" name="structure_results" :value="JSON.stringify(structureResults)">

          <button 
            type="submit" 
            :disabled="form.processing" 
            class="flex w-full justify-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50"
          >
            {{ form.processing ? 'Сохранение...' : 'Сохранить и вернуться к отчету' }}
          </button>
        </form>
      </aside>
    </main>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
  report: Object,
  student: Object,
  downloadUrl: String,
  analysisResult: { type: [Object, null], default: null },
  analysisError: { type: [String, null], default: null },
  sections: { type: Array, default: () => [] },
  mistakes: { type: Array, default: () => [] },
});

// Реф для хранения результатов проверки структуры
const structureResults = ref({});

const form = useForm({
  status: 'refinement',
  remarks: '',
  structure_results: {},
});

const display = computed(() => props.analysisResult);
const displayedError = computed(() => props.analysisError);
const sections = computed(() => props.sections || []);

// Инициализируем structureResults при получении данных анализа
watch(display, (newDisplay) => {
  if (newDisplay?.structured_criteria) {
    structureResults.value = {};
    
    newDisplay.structured_criteria.forEach(section => {
      section.criteria.forEach(criteria => {
        structureResults.value[criteria.criteria_id] = {
          criteria_id: criteria.criteria_id,
          present: criteria.present,
          comment: criteria.comment
        };
      });
    });
    
    // Обновляем form.structure_results
    form.structure_results = { ...structureResults.value };
  }
}, { immediate: true });

const structuredCriteria = computed(() => {
  return display.value?.structured_criteria || display.value?.parsed_criteria || [];
});

const isTitlePageValid = computed(() => {
  if (!display.value?.title_validation?.roles) return false;
  const roles = display.value.title_validation.roles;
  return roles.student?.present && roles.leader?.present && roles.student?.name && roles.leader?.name;
});
const getTocMessageClass = (msg) => {
  if (msg.includes('Отсутствует') || msg.includes('не содержит') || msg.includes('не обнаружено')) {
    return 'bg-red-50 text-red-700 border-red-200';
  } else if (msg.includes('Присутствует') || msg.includes('содержит') || msg.includes('обнаружено')) {
    return 'bg-green-50 text-green-700 border-green-200';
  } else {
    return 'bg-blue-50 text-blue-700 border-blue-200';
  }
};


const getTocMessageIcon = (msg) => {
  if (msg.includes('Отсутствует') || msg.includes('не содержит') || msg.includes('не обнаружено')) {
    return 'text-red-500 text-lg';
  } else if (msg.includes('Присутствует') || msg.includes('содержит') || msg.includes('обнаружено')) {
    return 'text-green-500 text-lg';
  } else {
    return 'text-blue-500 text-lg';
  }
};
const parsedAi = computed(() => {
  try {
    const ai = display.value?.criteria_ai || display.value?.ai;
    if (!ai) return null;
    if (typeof ai === 'string') return JSON.parse(ai);
    return ai;
  } catch {
    return display.value?.ai || null;
  }
});

// Получаем данные критериев из AI анализа
const parsedCriteria = computed(() => {
  try {
    if (parsedAi.value?.criteria_analysis) {
      return parsedAi.value.criteria_analysis;
    }
    return null;
  } catch {
    return null;
  }
});

// Группируем критерии по подразделам
const groupedCriteria = computed(() => {
  if (!parsedCriteria.value) return [];
  
  // Создаем плоский справочник подразделов для быстрого поиска
  const subsectionsMap = {};
  sections.value.forEach(section => {
    section.subsections.forEach(subsection => {
      subsectionsMap[subsection.id] = {
        id: subsection.id,
        name: subsection.name,
        section_id: subsection.section_id,
        section_name: section.name
      };
    });
  });
  
  const groups = {};
  parsedCriteria.value.forEach(item => {
    const subsectionId = item.subsection_id;
    if (!subsectionId) return; // Пропускаем элементы без subsection_id
    
    if (!groups[subsectionId]) {
      // Получаем информацию о подразделе из нашего справочника
      const subsectionInfo = subsectionsMap[subsectionId] || { name: `Раздел ${subsectionId}` };
      
      groups[subsectionId] = {
        subsection_id: subsectionId,
        subsection_name: subsectionInfo.name,
        section_name: subsectionInfo.section_name,
        criteria: []
      };
    }
    
    // Добавляем критерий в группу с расширенной информацией
    const criteriaItem = {
      ...item,
      text: item.text || item.criteria_name || 'Критерий без названия',
    };
    groups[subsectionId].criteria.push(criteriaItem);
  });
  
  // Сортируем разделы по порядку из справочника
  return Object.values(groups).sort((a, b) => {
    const aSection = subsectionsMap[a.subsection_id];
    const bSection = subsectionsMap[b.subsection_id];
    if (!aSection || !bSection) return 0;
    if (aSection.section_id !== bSection.section_id) {
      return aSection.section_id - bSection.section_id;
    }
    return a.subsection_id - b.subsection_id;
  });
});

// Проверяем общее соответствие структуры
const structureComplies = computed(() => {
  const structure = display.value?.structure;
  if (!structure) return false;
  return structure.complies ?? structure.structure_complies ?? structure;
});

// Получаем параметры титульного листа без ролей
const titlepageEntries = computed(() => {
  const validation = display.value?.title_validation || {};
  return Object.entries(validation)
    .filter(([key]) => key !== 'roles')
    .reduce((acc, [key, value]) => {
      acc[key] = value;
      return acc;
    }, {});
});

const prettifyTitleKey = (key) => {
  const map = {
    title_page_detected: 'Титульный лист обнаружен',
    has_topic: 'Тема работы указана',
    has_year: 'Год указан',
    has_city: 'Город указан',
    has_department: 'Кафедра указана',
    has_group: 'Группа указана',
  };
  return map[key] || key.replace(/_/g, ' ');
};

const formatTitleValue = (value) => {
  if (typeof value === 'boolean') {
    return value ? 'Да' : 'Нет';
  }
  return value === null || value === undefined ? 'Не определено' : String(value);
};

const isObject = v => v && typeof v === 'object' && !Array.isArray(v);

const booleanLabel = v => {
  if (v === null || v === undefined) return 'Не проверено';
  if (typeof v === 'boolean') return v ? 'Да' : 'Нет';
  const s = String(v).toLowerCase();
  return ['true', 'yes', 'да'].includes(s) ? 'Да' : ['false', 'no', 'нет'].includes(s) ? 'Нет' : String(v);
};

const prettifyKey = k => {
  const map = {
    student_name: 'Студент',
    topic: 'Тема',
    roles: 'Роли и подписи',
    leader: 'Руководитель',
    student: 'Студент',
  };
  return map[k] || k.replace(/_/g, ' ');
};

const submitReview = () => {
  // Обновляем structure_results перед отправкой
  form.structure_results = { ...structureResults.value };
  form.post(route('employee.report.check.submit', props.report.id));
};

const downloadFile = () => {
  const url = props.downloadUrl || `/employee/reports/${props.report?.id}/document/download`;
  window.location.href = url;
};
</script>