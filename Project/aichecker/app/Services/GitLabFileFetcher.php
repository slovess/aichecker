<?php

namespace App\Services;

use App\Models\Student;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class GitLabFileFetcher
{
    protected $gitlabToken;

    public function __construct()
    {
        $this->gitlabToken = env('GITLAB_PRIVATE_TOKEN');
    }

    /**
     * Клонирует репозиторий студента и возвращает путь к файлу ПЗ.
     */
    public function fetchDocument(Student $student): string
    {
        if (empty($student->login)) {
            throw new \Exception("У студента {$student->surname} не указан логин для GitLab.");
        }

        // Проверяем наличие Git
        if (!$this->isGitAvailable()) {
            throw new \Exception(
                "Git не установлен или недоступен в системе.\n" .
                "Убедитесь, что Git установлен и доступен в PATH."
            );
        }

        // Проверяем наличие токена
        if (empty($this->gitlabToken)) {
            Log::warning('GitLab token is missing', ['student' => $student->login]);
            throw new \Exception(
                "Токен доступа к GitLab не настроен.\n" .
                "Установите переменную окружения GITLAB_PRIVATE_TOKEN в файле .env"
            );
        }

        $repoUrl = "https://gitlab.irkat.ru/{$student->login}/kp_v.02.git";
        $authenticatedRepoUrl = $this->getAuthenticatedRepoUrl($repoUrl);
        $tempPath = storage_path('app/temp_clones/' . $student->login);
        
        // Создаем директорию для временных клонов, если её нет
        $tempClonesDir = storage_path('app/temp_clones');
        if (!File::isDirectory($tempClonesDir)) {
            File::makeDirectory($tempClonesDir, 0755, true);
        }
        
        // Очищаем старую директорию более надежным способом
        $this->forceDeleteDirectory($tempPath);
        
        // Убеждаемся, что директория действительно удалена перед клонированием
        if (File::isDirectory($tempPath)) {
            Log::warning('Directory still exists after deletion attempt, retrying', [
                'path' => $tempPath
            ]);
            // Даем системе время на освобождение ресурсов
            sleep(2);
            $this->forceDeleteDirectory($tempPath);
            
            // Если директория все еще существует, выбрасываем исключение
            if (File::isDirectory($tempPath)) {
                throw new \Exception(
                    "Не удалось очистить временную директорию: {$tempPath}\n" .
                    "Возможно, директория используется другим процессом.\n" .
                    "Попробуйте удалить её вручную или перезапустить сервер."
                );
            }
        }

        // 1. Проверяем существование репозитория с аутентификацией
        if (!$this->repositoryExists($authenticatedRepoUrl)) {
            $errorDetails = $this->getRepositoryCheckError($authenticatedRepoUrl);
            throw new \Exception(
                "Репозиторий не найден или недоступен: {$repoUrl}\n\n" .
                "Проверьте:\n" .
                "1. Существует ли репозиторий: https://gitlab.irkat.ru/{$student->login}/kp_v.02\n" .
                "2. Правильность логина студента: {$student->login}\n" .
                "3. Наличие токена доступа (GITLAB_PRIVATE_TOKEN)\n" .
                "4. Доступность GitLab сервера (gitlab.irkat.ru)\n" .
                ($errorDetails ? "\nДетали ошибки: {$errorDetails}" : "")
            );
        }

        // 2. Клонируем репозиторий с аутентификацией
        // Убираем лишний слэш в конце URL если есть
        $cleanAuthenticatedUrl = rtrim($authenticatedRepoUrl, '/');
        
        Log::info('Cloning repository with authentication', [
            'student' => $student->login,
            'repo_url' => $repoUrl
        ]);
        
        // На Windows используем cmd /c для правильной работы с переменными окружения
        if (PHP_OS_FAMILY === 'Windows') {
            $cloneCommand = ['cmd', '/c', 'git', 'clone', '--branch', 'main', '--depth', '1', $cleanAuthenticatedUrl, $tempPath];
            $cloneCommandNoBranch = ['cmd', '/c', 'git', 'clone', '--depth', '1', $cleanAuthenticatedUrl, $tempPath];
        } else {
            $cloneCommand = ['git', 'clone', '--branch', 'main', '--depth', '1', $cleanAuthenticatedUrl, $tempPath];
            $cloneCommandNoBranch = ['git', 'clone', '--depth', '1', $cleanAuthenticatedUrl, $tempPath];
        }
        
        $process = new Process($cloneCommand);
        $process->setTimeout(120);
        $process->setEnv($this->getGitEnv());
        $process->run();

        if (!$process->isSuccessful()) {
            // Пробуем клонировать без указания ветки
            $process = new Process($cloneCommandNoBranch);
            $process->setTimeout(120);
            $process->setEnv($this->getGitEnv());
            $process->run();

            if (!$process->isSuccessful()) {
                $error = $process->getErrorOutput();
                $output = $process->getOutput();
                
                Log::error('Git clone failed with authentication', [
                    'student' => $student->login,
                    'error' => $error,
                    'output' => $output,
                    'repo_url' => $this->maskToken($cleanAuthenticatedUrl),
                    'command' => implode(' ', $cloneCommandNoBranch)
                ]);
                
                throw new \Exception("Ошибка клонирования репозитория: " . $this->parseGitError($error));
            }
        }

        // 3. Ищем файл документа
        $documentPath = $this->findDocumentFile($tempPath);
        
        if (!$documentPath) {
            $files = $this->scanDirectory($tempPath);
            $this->cleanup($student);
            
            throw new \Exception(
                "Файл 'Docs/пз.docx' не найден в репозитории.\n" .
                "Найдены файлы:\n" . implode("\n", array_slice($files, 0, 15))
            );
        }

        Log::info('Document found successfully', [
            'student' => $student->login,
            'path' => $documentPath,
            'file_size' => filesize($documentPath)
        ]);

        return $documentPath;
    }

    /**
     * Добавляет аутентификацию в URL репозитория
     */
    private function getAuthenticatedRepoUrl(string $repoUrl): string
    {
        if ($this->gitlabToken) {
            // Формат: https://oauth2:TOKEN@gitlab.irkat.ru/username/repo.git
            return str_replace(
                'https://', 
                "https://oauth2:{$this->gitlabToken}@", 
                $repoUrl
            );
        }
        
        return $repoUrl;
    }

    /**
     * Проверяет, доступен ли Git в системе
     */
    private function isGitAvailable(): bool
    {
        try {
            // На Windows используем cmd /c для правильной работы с переменными окружения
            if (PHP_OS_FAMILY === 'Windows') {
                $command = ['cmd', '/c', 'git', '--version'];
            } else {
                $command = ['git', '--version'];
            }
            
            $process = new Process($command);
            $process->setTimeout(5);
            $process->setEnv($this->getGitEnv());
            $process->run();
            return $process->isSuccessful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Получает переменные окружения для Git процесса
     */
    private function getGitEnv(): array
    {
        // Наследуем переменные окружения - используем getenv() для получения системных переменных
        $env = [];
        
        // Получаем PATH из окружения
        $path = getenv('PATH') ?: ($_SERVER['PATH'] ?? $_ENV['PATH'] ?? '');
        if ($path) {
            $env['PATH'] = $path;
        }
        
        // Копируем другие важные переменные окружения
        $importantVars = ['SystemRoot', 'TEMP', 'TMP', 'USERPROFILE', 'HOME', 'COMSPEC'];
        foreach ($importantVars as $var) {
            $value = getenv($var);
            if ($value !== false) {
                $env[$var] = $value;
            }
        }
        
        // Для Windows: настройки для улучшения работы с сетью
        if (PHP_OS_FAMILY === 'Windows') {
            $env['GIT_TERMINAL_PROMPT'] = '0'; // Отключаем интерактивные запросы
            
            // Убеждаемся, что PATH содержит путь к Git
            $gitPath = $this->findGitPath();
            if ($gitPath && !empty($env['PATH'])) {
                // Добавляем путь к Git в начало PATH если его там нет
                if (strpos($env['PATH'], $gitPath) === false) {
                    $env['PATH'] = $gitPath . ';' . $env['PATH'];
                }
            } elseif ($gitPath) {
                // Если PATH пустой, устанавливаем его
                $env['PATH'] = $gitPath;
            }
        }
        
        // Настройки для улучшения работы с сетью
        $env['GIT_HTTP_LOW_SPEED_LIMIT'] = '1000';
        $env['GIT_HTTP_LOW_SPEED_TIME'] = '30';
        
        // Если нужно отключить SSL проверку (для внутренних серверов с самоподписанными сертификатами)
        // Можно установить GITLAB_SSL_VERIFY=false в .env
        if (env('GITLAB_SSL_VERIFY', 'true') === 'false') {
            $env['GIT_SSL_NO_VERIFY'] = '1';
        }
        
        return $env;
    }

    /**
     * Находит путь к Git на Windows
     */
    private function findGitPath(): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        // Стандартные пути установки Git на Windows
        $possiblePaths = [
            'C:\\Program Files\\Git\\cmd',
            'C:\\Program Files (x86)\\Git\\cmd',
            'C:\\Program Files\\Git\\bin',
            'C:\\Program Files (x86)\\Git\\bin',
        ];

        foreach ($possiblePaths as $path) {
            if (is_dir($path) && file_exists($path . '\\git.exe')) {
                return $path;
            }
        }

        // Пробуем найти через where (если доступен)
        try {
            $process = new Process(['where', 'git']);
            $process->setTimeout(5);
            $process->run();
            if ($process->isSuccessful()) {
                $output = trim($process->getOutput());
                if (!empty($output)) {
                    $gitExePath = $output;
                    $gitDir = dirname($gitExePath);
                    return $gitDir;
                }
            }
        } catch (\Exception $e) {
            // Игнорируем ошибки
        }

        return null;
    }

    /**
     * Проверяет существование репозитория с аутентификацией
     */
    private function repositoryExists(string $authenticatedRepoUrl): bool
    {
        try {
            // Убираем лишний слэш в конце URL если есть
            $cleanUrl = rtrim($authenticatedRepoUrl, '/');
            
            // На Windows используем cmd /c для правильной работы с переменными окружения
            if (PHP_OS_FAMILY === 'Windows') {
                $command = ['cmd', '/c', 'git', 'ls-remote', $cleanUrl, 'HEAD'];
            } else {
                $command = ['git', 'ls-remote', $cleanUrl, 'HEAD'];
            }
            
            $process = new Process($command);
            $process->setTimeout(30);
            $process->setEnv($this->getGitEnv());
            $process->run();
            
            if (!$process->isSuccessful()) {
                $error = $process->getErrorOutput();
                Log::warning('Repository check failed', [
                    'error' => $error,
                    'repo_url' => $this->maskToken($cleanUrl),
                    'output' => $process->getOutput(),
                    'command' => implode(' ', $command),
                    'env_path' => substr($this->getGitEnv()['PATH'] ?? '', 0, 200)
                ]);
            }
            
            return $process->isSuccessful();
        } catch (\Exception $e) {
            Log::warning('Repository check exception', [
                'error' => $e->getMessage(),
                'repo_url' => $this->maskToken($authenticatedRepoUrl)
            ]);
            return false;
        }
    }

    /**
     * Получает детали ошибки при проверке репозитория
     */
    private function getRepositoryCheckError(string $authenticatedRepoUrl): string
    {
        try {
            // Убираем лишний слэш в конце URL если есть
            $cleanUrl = rtrim($authenticatedRepoUrl, '/');
            
            // На Windows используем cmd /c для правильной работы с переменными окружения
            if (PHP_OS_FAMILY === 'Windows') {
                $command = ['cmd', '/c', 'git', 'ls-remote', $cleanUrl, 'HEAD'];
            } else {
                $command = ['git', 'ls-remote', $cleanUrl, 'HEAD'];
            }
            
            $process = new Process($command);
            $process->setTimeout(30);
            $process->setEnv($this->getGitEnv());
            $process->run();
            
            if (!$process->isSuccessful()) {
                $error = $process->getErrorOutput();
                return $this->parseGitError($error);
            }
        } catch (\Exception $e) {
            return $e->getMessage();
        }
        
        return '';
    }

    /**
     * Маскирует токен в логах
     */
    private function maskToken(string $url): string
    {
        return preg_replace('/https:\/\/oauth2:[^@]+@/', 'https://oauth2:***@', $url);
    }

    /**
     * Парсит ошибки Git для пользователя
     */
    private function parseGitError(string $error): string
    {
        // Ошибки подключения
        if (str_contains($error, 'getaddrinfo') || str_contains($error, 'unable to access')) {
            $message = "Не удается подключиться к GitLab.\n\n";
            $message .= "Возможные причины:\n";
            $message .= "1. Проблемы с DNS (не удается разрешить имя gitlab.irkat.ru)\n";
            $message .= "2. Проблемы с сетевым подключением\n";
            $message .= "3. GitLab сервер недоступен\n";
            $message .= "4. Проблемы с SSL сертификатом\n\n";
            $message .= "Попробуйте:\n";
            $message .= "- Проверить доступность https://gitlab.irkat.ru в браузере\n";
            $message .= "- Проверить настройки прокси и файрвола\n";
            $message .= "- Выполнить команду: git config --global http.sslVerify false (для тестирования)";
            return $message;
        }

        if (str_contains($error, 'Repository not found') || str_contains($error, '404')) {
            return "Репозиторий не найден. Проверьте существование репозитория и права доступа.";
        }

        if (str_contains($error, 'Authentication failed') || str_contains($error, '401')) {
            return "Ошибка аутентификации. Проверьте токен доступа (GITLAB_PRIVATE_TOKEN).";
        }

        if (str_contains($error, 'SSL') || str_contains($error, 'certificate')) {
            return "Ошибка SSL сертификата. Для внутреннего GitLab может потребоваться отключить проверку SSL:\n" .
                   "git config --global http.sslVerify false";
        }

        if (str_contains($error, 'fatal')) {
            // Обрезаем длинные выводы
            $lines = explode("\n", $error);
            foreach ($lines as $line) {
                if (str_contains($line, 'fatal:')) {
                    $fatalMessage = trim(str_replace('fatal:', '', $line));
                    // Убираем лишние детали для пользователя
                    if (strlen($fatalMessage) > 200) {
                        $fatalMessage = substr($fatalMessage, 0, 200) . '...';
                    }
                    return $fatalMessage;
                }
            }
        }

        return substr($error, 0, 300) . '...'; // Ограничиваем длину ошибки
    }

    /**
     * Ищет файл документа в репозитории
     */
    private function findDocumentFile(string $tempPath): ?string
    {
        $possiblePaths = [
            'Docs/пз.docx',
            'Docs/ПЗ.docx',
            'docs/пз.docx', 
            'docs/ПЗ.docx',
            'пз.docx',
            'ПЗ.docx',
            'Документация/пз.docx',
            'Documentation/пз.docx',
            'курсовая.docx',
            'Курсовая.docx',
            'пояснительная.docx',
            'Пояснительная.docx',
        ];

        foreach ($possiblePaths as $relativePath) {
            $fullPath = $tempPath . '/' . $relativePath;
            if (File::exists($fullPath)) {
                return $fullPath;
            }
        }

        return null;
    }

    /**
     * Сканирует директорию для отладки
     */
    private function scanDirectory(string $path): array
    {
        $files = [];
        
        if (!is_dir($path)) {
            return $files;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relativePath = str_replace($path . '/', '', $file->getPathname());
                $files[] = $relativePath;
            }
        }

        return $files;
    }

    /**
     * Принудительно удаляет директорию со всеми файлами
     */
    private function forceDeleteDirectory(string $path): void
    {
        if (!File::isDirectory($path)) {
            return;
        }

        try {
            // На Windows может потребоваться несколько попыток из-за блокировок файлов
            $maxAttempts = 3;
            $attempt = 0;
            
            while ($attempt < $maxAttempts) {
                try {
                    // Пробуем удалить через File facade
                    File::deleteDirectory($path);
                    
                    // Проверяем, что директория действительно удалена
                    if (!File::isDirectory($path)) {
                        return;
                    }
                    
                    // Если директория все еще существует, пробуем через системные команды
                    if (PHP_OS_FAMILY === 'Windows') {
                        // Используем rmdir /s /q для Windows
                        $process = new Process(['cmd', '/c', 'rmdir', '/s', '/q', $path]);
                        $process->setTimeout(10);
                        $process->run();
                        
                        // Даем системе время на удаление
                        usleep(500000); // 0.5 секунды
                    } else {
                        // Используем rm -rf для Unix-систем
                        $process = new Process(['rm', '-rf', $path]);
                        $process->setTimeout(10);
                        $process->run();
                    }
                    
                    // Проверяем результат
                    if (!File::isDirectory($path)) {
                        return;
                    }
                    
                    $attempt++;
                    if ($attempt < $maxAttempts) {
                        // Ждем перед следующей попыткой
                        sleep(1);
                    }
                } catch (\Exception $e) {
                    Log::warning('Directory deletion attempt failed', [
                        'path' => $path,
                        'attempt' => $attempt + 1,
                        'error' => $e->getMessage()
                    ]);
                    $attempt++;
                    if ($attempt < $maxAttempts) {
                        sleep(1);
                    }
                }
            }
            
            // Если все попытки не удались, логируем предупреждение
            if (File::isDirectory($path)) {
                Log::warning('Failed to delete directory after multiple attempts', [
                    'path' => $path,
                    'attempts' => $maxAttempts
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error deleting directory', [
                'path' => $path,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Очищает временные файлы
     */
    public function cleanup(Student $student): void
    {
        $tempPath = storage_path('app/temp_clones/' . $student->login);
        $this->forceDeleteDirectory($tempPath);
    }
}