<template>
  <div class="min-h-screen bg-slate-100">
    <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <nav class="text-slate-700"></nav>
        <div class="flex items-center gap-3">
          <span v-if="student" class="hidden text-sm text-slate-700 sm:block">{{ student.fullName }}</span>
          <button
            type="button"
            class="rounded-md bg-red-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-600"
            @click="logout"
          >
            Выйти
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl p-4 sm:p-6 md:p-8">
      <section class="rounded-2xl bg-white p-6 shadow-card ring-1 ring-black/5" v-if="student">
        <h1 class="mb-6 text-xl font-semibold text-slate-800">Информация о студенте</h1>

        <div class="grid grid-cols-1 gap-x-8 gap-y-6 md:grid-cols-2">
          <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
            <h2 class="mb-3 text-sm font-semibold text-slate-700">Личные данные</h2>
            <p class="text-sm text-slate-700"><span class="font-medium">ФИО:</span> {{ student.fullName }}</p>
            <p class="text-sm text-slate-700"><span class="font-medium">Группа:</span> {{ student.group }}</p>
            <p class="text-sm text-slate-700"><span class="font-medium">Учебный план:</span> {{ student.plan }}</p>

            <div v-if="currentFile" class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
              <p class="text-sm text-blue-700 mb-2">
                <span class="font-medium">Ссылка на репозиторий:</span>
              </p>
              <a :href="currentFile.reference" target="_blank" class="text-blue-600 hover:text-blue-800 underline text-sm block mb-1 break-all">
                {{ currentFile.reference }}
              </a>
              <p class="text-xs text-slate-500">
                Добавлена: {{ formatDate(currentFile.date, { day: 'numeric', month: 'long', year: 'numeric' }) }}
                <span class="ml-2 capitalize">Статус: {{ currentFile.status }}</span>
              </p>
            </div>
            <div v-else class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-md">
              <p class="text-sm text-yellow-700">
                Ссылка на репозиторий еще не назначена. Обратитесь к преподавателю.
              </p>
            </div>
          </div>

          <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
             <h2 class="mb-3 text-sm font-semibold text-slate-700">Ветки и коммиты</h2>
             <div v-if="!currentFile" class="text-sm text-slate-500">
                Ссылка на репозиторий не назначена.
             </div>
             <div v-else>
                <div v-if="isLoadingBranches" class="text-sm text-slate-500 mb-4">
                    <div class="flex items-center gap-2">
                      <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                      Загрузка списка веток...
                    </div>
                </div>
                <div v-else-if="branchesError" class="p-3 bg-red-100 border border-red-300 text-red-700 rounded-md text-sm mb-4">
                    Ошибка при загрузке веток: {{ branchesError }}
                </div>
                
                <div v-else-if="branches.length > 0" class="mb-4">
                    <label class="block text-xs font-medium text-slate-600 mb-2">Выберите ветку:</label>
                    <select 
                        v-model="selectedBranch" 
                        @change="fetchCommits(selectedBranch)"
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option v-for="branch in branches" :key="branch.name" :value="branch.name">
                            {{ branch.name }}
                            <span v-if="branch.default"> (основная)</span>
                            <span v-if="branch.protected"> (защищенная)</span>
                        </option>
                    </select>
                </div>

                <div v-if="isLoadingCommits" class="text-sm text-slate-500">
                    <div class="flex items-center gap-2">
                      <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                      Загрузка коммитов...
                    </div>
                </div>
                <div v-else-if="commitsError" class="p-3 bg-red-100 border border-red-300 text-red-700 rounded-md text-sm">
                    Ошибка при загрузке коммитов: {{ commitsError }}
                </div>
                <div v-else-if="commits.length > 0">
                    <div class="text-xs text-slate-500 mb-2">
                        Найдено коммитов: {{ commits.length }}
                    </div>
                    
                    <ul class="space-y-3 mb-4">
                        <li v-for="commit in displayedCommits" :key="commit.id" class="p-3 bg-white border border-slate-200 rounded-md shadow-sm">
                            <p class="font-semibold text-slate-800 text-sm break-words">{{ commit.message }}</p>
                            <div class="text-xs text-slate-500 mt-2 flex justify-between items-center">
                                <span class="font-medium">Автор: {{ commit.author }}</span>
                                <span class="text-right">Дата: {{ commit.date }}</span>
                            </div>
                            <a :href="commit.url" target="_blank" class="text-xs text-blue-600 hover:underline mt-1 inline-block">
                                Посмотреть на GitLab
                            </a>
                        </li>
                    </ul>
                  
                    <div class="flex justify-center" v-if="commits.length > 3">
                        <button 
                            @click="toggleCommits" 
                            class="px-4 py-2 text-sm bg-slate-200 hover:bg-slate-300 rounded-md transition-colors"
                        >
                            {{ showAllCommits ? 'Свернуть' : `Показать все коммиты (${commits.length})` }}
                        </button>
                    </div>
                </div>
                <div v-else-if="selectedBranch" class="text-sm text-slate-500">
                    Коммиты не найдены в ветке "{{ selectedBranch }}".
                </div>
                <div v-else class="text-sm text-slate-500">
                    Выберите ветку для просмотра коммитов.
                </div>
             </div>
          </div>
        </div>

        <div class="mt-8 rounded-xl bg-slate-50 p-6 ring-1 ring-slate-200">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-slate-800">История проверок работ</h2>
            <button
              v-if="reports.length > 0"
              @click="generatePDF"
              :disabled="isGeneratingPDF"
              class="flex items-center gap-2 px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600 disabled:bg-red-300 transition-colors text-sm font-medium"
            >
              <div v-if="isGeneratingPDF" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
              <span>{{ isGeneratingPDF ? 'Формирование PDF...' : 'Скачать PDF отчет' }}</span>
            </button>
          </div>
          
          <div v-if="reports.length === 0" class="text-center py-8">
            <p class="text-slate-500 text-sm">Проверки работ пока не проводились</p>
          </div>

          <div v-else class="space-y-4">
            <div v-for="report in reports" :key="report.id" 
                 class="bg-white rounded-lg border border-slate-200 p-5 hover:shadow-md transition-shadow">
              <div class="flex items-start justify-between mb-3">
                <div>
                  <h3 class="font-semibold text-slate-800 text-base">{{ report.title }}</h3>
                  <p class="text-sm text-slate-500 mt-1">
                    Создана: {{ formatDate(report.created_at) }} • 
                    Обновлена: {{ formatDate(report.updated_at) }}
                  </p>
                </div>
                <span :class="getStatusBadgeClass(report.status)">
                  {{ getStatusText(report.status) }}
                </span>
              </div>

              <div v-if="report.latest_review" class="mt-4 p-4 bg-slate-50 rounded-lg border border-slate-100">
                <div class="flex items-center justify-between mb-2">
                  <span class="text-sm font-medium text-slate-700">Последняя проверка</span>
                  <span class="text-xs text-slate-500">
                    {{ formatDate(report.latest_review.created_at) }}
                  </span>
                </div>
                
                <div v-if="report.latest_review.remarks" class="mb-3">
                  <p class="text-sm font-medium text-slate-600 mb-1">Комментарий преподавателя:</p>
                  <p class="text-sm text-slate-700 bg-white p-3 rounded border border-slate-200 whitespace-pre-wrap">
                    {{ report.latest_review.remarks }}
                  </p>
                </div>
              </div>
<div v-if="report.found_criteria && report.found_criteria.length > 0" class="mb-4">
  <p class="text-sm font-medium text-green-600 mb-2">
    ✅ Выполнено критериев: {{ report.found_criteria_count }}/{{ report.total_criteria_count }}
  </p>
  <div class="space-y-3">
    <div v-for="item in report.found_criteria" :key="item.id" 
         class="text-xs bg-green-50 p-3 rounded border border-green-200">
      <div class="flex items-start gap-2">
        <span class="text-green-500 mt-0.5 flex-shrink-0">✓</span>
        <div class="flex-1">
          <span class="break-words font-medium text-green-800">{{ item.title }}</span>
          <p v-if="item.description" class="text-green-600 mt-1 text-xs opacity-75">
            {{ item.description }}
          </p>
          <p v-if="item.section" class="text-green-500 mt-1 text-xs font-medium">
            Раздел: {{ item.section }}
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Ошибки -->
<div v-if="report.mistakes_count > 0" class="mt-3">
  <p class="text-sm font-medium text-red-600 mb-2">
    ❌ Требуют доработки: {{ report.mistakes_count }}
  </p>
  <div class="space-y-2">
    <div v-for="mistake in report.recent_mistakes" :key="mistake.id" 
         class="text-xs text-red-700 bg-red-50 p-2 rounded border border-red-200 flex items-start gap-2">
      <span class="text-red-500 mt-0.5 flex-shrink-0">✗</span>
      <span class="break-words">{{ mistake.title }}</span>
    </div>
  </div>
</div>

<div v-if="report.found_criteria_count === report.total_criteria_count && report.mistakes_count === 0" 
     class="text-sm text-green-600 bg-green-50 p-3 rounded border border-green-200 text-center">
  ✅ Все критерии выполнены успешно!
</div>

<div v-else-if="report.found_criteria_count > 0" 
     class="text-sm text-blue-600 bg-blue-50 p-2 rounded border border-blue-200 text-center">
  📊 Прогресс: {{ Math.round((report.found_criteria_count / report.total_criteria_count) * 100) }}% выполнено
</div>

              <div v-else class="mt-3 text-sm text-slate-500 bg-slate-100 p-3 rounded">
                Работа еще не проверялась преподавателем
              </div>
            </div>
          </div>
        </div>
      </section>

      <div v-else class="text-center text-slate-500 py-10">
        <div class="flex items-center justify-center gap-2">
          <div class="w-5 h-5 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
          Загрузка данных студента...
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import { ref, computed, onMounted, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'

export default {
  setup() {
    const page = usePage()
    const student = ref(page.props.student)
    const successMessage = ref('')
    const reports = ref([])
    const isLoadingReports = ref(false)
    const isGeneratingPDF = ref(false)

    const branches = ref([])
    const commits = ref([])
    const selectedBranch = ref('')
    const isLoadingBranches = ref(false)
    const isLoadingCommits = ref(false)
    const branchesError = ref('')
    const commitsError = ref('')
    
    const showAllCommits = ref(false)

    const currentFile = computed(() => {
      return student.value?.files?.length > 0 ? student.value.files[0] : null
    })

    const displayedCommits = computed(() => {
      if (showAllCommits.value) {
        return commits.value
      } else {
        return commits.value.slice(0, 3)
      }
    })

    const logout = () => router.post('/logout')

    const formatDate = (dateString, options = {}) => {
      if (!dateString) return ''
      const defaultOptions = { year: 'numeric', month: 'long', day: 'numeric' }
      return new Date(dateString).toLocaleDateString('ru-RU', { ...defaultOptions, ...options })
    }

    const toggleCommits = () => {
      showAllCommits.value = !showAllCommits.value
    }

    const getStatusText = (status) => {
      return {
        'new': 'На проверке',
        'approved': 'Одобрено',
        'refinement': 'Доработка',
        'rejected': 'Отклонено'
      }[status] || status
    }

    const getStatusBadgeClass = (status) => {
      const baseClasses = 'px-3 py-1 rounded-full text-xs font-semibold'
      const statusClasses = {
        'new': 'bg-blue-100 text-blue-800',
        'approved': 'bg-green-100 text-green-800',
        'refinement': 'bg-yellow-100 text-yellow-800',
        'rejected': 'bg-red-100 text-red-800'
      }
      return `${baseClasses} ${statusClasses[status] || 'bg-gray-100 text-gray-800'}`
    }

    const fetchReports = async () => {
      if (!student.value?.id) return
      
      isLoadingReports.value = true
      try {
        const response = await axios.get('/student/reports')
        reports.value = response.data
      } catch (error) {
        console.error('Ошибка при загрузке отчетов:', error)
      } finally {
        isLoadingReports.value = false
      }
    }

    const generatePDF = async () => {
  isGeneratingPDF.value = true
  try {
    console.log('Starting PDF generation...')
    
    const response = await axios.get('/student/generate-pdf', {
      responseType: 'blob',
      timeout: 60000 // Увеличиваем таймаут до 60 секунд
    })
    
    console.log('PDF response received:', response)
    
    // Проверяем content-type
    const contentType = response.headers['content-type']
    console.log('Content-Type:', contentType)
    
    if (contentType && contentType.includes('application/pdf')) {
      // Создаем ссылку для скачивания PDF
      const url = window.URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
      const link = document.createElement('a')
      link.href = url
      link.setAttribute('download', `отчет_${student.value.fullName}_${new Date().toLocaleDateString('ru-RU')}.pdf`)
      document.body.appendChild(link)
      link.click()
      link.remove()
      window.URL.revokeObjectURL(url)
      
      console.log('PDF downloaded successfully')
    } else {
      // Если это не PDF, возможно это JSON с ошибкой
      const text = await new Response(response.data).text()
      console.error('Server returned non-PDF response:', text)
      
      try {
        const errorData = JSON.parse(text)
        throw new Error(errorData.message || errorData.error || 'Неизвестная ошибка сервера')
      } catch (e) {
        throw new Error('Сервер вернул не PDF файл: ' + text.substring(0, 100))
      }
    }
    
  } catch (error) {
    console.error('Ошибка при генерации PDF:', error)
    
    let errorMessage = 'Произошла ошибка при формировании PDF отчета'
    
    if (error.response) {
      console.error('Response status:', error.response.status)
      console.error('Response data:', error.response.data)
      
      if (error.response.status === 500) {
        if (error.response.data && error.response.data.message) {
          errorMessage = `Ошибка сервера: ${error.response.data.message}`
        } else {
          errorMessage = 'Ошибка на сервере при генерации PDF. Попробуйте позже.'
        }
      } else if (error.response.status === 401) {
        errorMessage = 'Необходима авторизация'
        router.post('/logout')
      }
    } else if (error.code === 'ECONNABORTED') {
      errorMessage = 'Время ожидания генерации PDF истекло. Попробуйте еще раз.'
    } else if (error.message) {
      errorMessage = error.message
    }
    
    alert(errorMessage)
  } finally {
    isGeneratingPDF.value = false
  }
}

    const fetchBranches = async () => {
      if (!currentFile.value) return;

      isLoadingBranches.value = true
      branchesError.value = ''
      branches.value = []
      showAllCommits.value = false

      try {
        const response = await axios.get('/gitlab/branches')
        branches.value = response.data
        
        if (branches.value.length > 0) {
          selectedBranch.value = branches.value[0].name
          await fetchCommits(branches.value[0].name)
        }
      } catch (error) {
        branchesError.value = error.response?.data?.error || 'Произошла неизвестная ошибка при загрузке веток.'
        console.error(error);
      } finally {
        isLoadingBranches.value = false
      }
    }

    const fetchCommits = async (branchName = null) => {
      if (!currentFile.value) return;

      const branch = branchName || selectedBranch.value
      if (!branch) return;

      isLoadingCommits.value = true
      commitsError.value = ''
      commits.value = []
      showAllCommits.value = false

      try {
        const response = await axios.get('/gitlab/commits', {
          params: { branch: branch }
        })
        commits.value = response.data
      } catch (error) {
        commitsError.value = error.response?.data?.error || 'Произошла неизвестная ошибка при загрузке коммитов.'
        console.error(error);
      } finally {
        isLoadingCommits.value = false
      }
    }

    onMounted(() => {
      fetchReports()
      if (currentFile.value) {
        fetchBranches()
      }
    })

    watch(currentFile, (newFile, oldFile) => {
      if (newFile && newFile.reference !== oldFile?.reference) {
        fetchBranches()
      }

      if (!newFile) {
        branches.value = []
        commits.value = []
        selectedBranch.value = ''
        showAllCommits.value = false
      }
    })

    return { 
      student, 
      successMessage,
      reports,
      isLoadingReports,
      isGeneratingPDF,
      currentFile,
      logout, 
      formatDate,
      branches,
      commits,
      selectedBranch,
      isLoadingBranches,
      isLoadingCommits,
      branchesError,
      commitsError,
      fetchBranches,
      fetchCommits,
      showAllCommits,
      displayedCommits,
      toggleCommits,
      getStatusText,
      getStatusBadgeClass,
      generatePDF
    }
  }
}
</script>

<style scoped>
.shadow-card {
  box-shadow: 0 20px 50px rgba(31, 41, 55, 0.18);
}
</style>