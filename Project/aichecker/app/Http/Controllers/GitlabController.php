<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\File; // Убедитесь, что модель File существует

class GitlabController extends Controller
{
    public function fetchBranches(Request $request)
    {
        $student = Auth::guard('student')->user();
        $file = File::where('students_id', $student->id)->first();

        if (!$file) {
            \Log::info('GitLab API: No file found for student', ['student_id' => $student->id]);
            return response()->json(['error' => 'Ссылка на GitLab не найдена.'], 404);
        }

        \Log::info('GitLab API: Processing branches request', [
            'student_id' => $student->id,
            'file_reference' => $file->reference
        ]);

        // Извлекаем путь проекта из URL
        $projectPath = trim(parse_url($file->reference, PHP_URL_PATH), '/');
        $projectPath = rtrim($projectPath, '.git');
        $encodedProjectPath = urlencode($projectPath);

        $apiUrl = config('app.gitlab_api_url') . "/projects/{$encodedProjectPath}/repository/branches";
        $token = config('app.gitlab_private_token');

        \Log::info('GitLab API: Branches request details', [
            'project_path' => $projectPath,
            'encoded_path' => $encodedProjectPath,
            'api_url' => $apiUrl,
            'token_set' => !empty($token)
        ]);

        try {
            \Log::info('GitLab API: Making branches request', ['api_url' => $apiUrl]);
            
            $response = Http::withHeaders([
                'PRIVATE-TOKEN' => $token,
            ])->withOptions([
                'verify' => false,
            ])->get($apiUrl);
            
            \Log::info('GitLab API: Branches response received', [
                'status' => $response->status(),
                'successful' => $response->successful()
            ]);

            if ($response->failed()) {
                \Log::error('GitLab API: Branches request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'api_url' => $apiUrl
                ]);
                return response()->json(['error' => 'Не удалось получить ветки. Проверьте ссылку на репозиторий и права доступа.'], $response->status());
            }

            // Форматируем данные веток
            $branches = $response->json();
            $formattedBranches = array_map(function($branch) {
                return [
                    'name' => $branch['name'],
                    'default' => $branch['default'] ?? false,
                    'protected' => $branch['protected'] ?? false,
                    'last_commit' => [
                        'id' => $branch['commit']['short_id'],
                        'message' => $branch['commit']['title'],
                        'author' => $branch['commit']['author_name'],
                        'date' => (new \DateTime($branch['commit']['created_at']))->format('d.m.Y H:i'),
                        'url' => $branch['commit']['web_url'],
                    ]
                ];
            }, $branches);

            return response()->json($formattedBranches);

        } catch (\Exception $e) {
            \Log::error('GitLab API: Branches exception occurred', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Произошла ошибка при запросе веток к GitLab API.'], 500);
        }
    }

    public function fetchCommits(Request $request)
    {
        $student = Auth::guard('student')->user();
        $file = File::where('students_id', $student->id)->first();

        if (!$file) {
            \Log::info('GitLab API: No file found for student', ['student_id' => $student->id]);
            return response()->json(['error' => 'Ссылка на GitLab не найдена.'], 404);
        }

        // Получаем ветку из параметров запроса (по умолчанию main/master)
        $branch = $request->get('branch', 'main');

        \Log::info('GitLab API: Processing commits request', [
            'student_id' => $student->id,
            'file_reference' => $file->reference,
            'branch' => $branch
        ]);

        // Извлекаем путь проекта из URL
        // Пример: https://gitlab.irkat.ru/22058/kp_v.02.git -> 22058/kp_v.02
        $projectPath = trim(parse_url($file->reference, PHP_URL_PATH), '/');
        $projectPath = rtrim($projectPath, '.git');
        
        // Кодируем путь для использования в URL API
        $encodedProjectPath = urlencode($projectPath);

        $apiUrl = config('app.gitlab_api_url') . "/projects/{$encodedProjectPath}/repository/commits";
        $token = config('app.gitlab_private_token');

        \Log::info('GitLab API: Commits request details', [
            'project_path' => $projectPath,
            'encoded_path' => $encodedProjectPath,
            'api_url' => $apiUrl,
            'branch' => $branch,
            'token_set' => !empty($token)
        ]);

        try {
            \Log::info('GitLab API: Making request', ['api_url' => $apiUrl]);
            
            $response = Http::withHeaders([
                'PRIVATE-TOKEN' => $token,
            ])->withOptions([
                'verify' => false, // Отключаем проверку SSL для локальной разработки
            ])->get($apiUrl, [
                'per_page' => 10, // Получаем последние 10 коммитов
                'ref_name' => $branch, // Указываем ветку
            ]);
            
            \Log::info('GitLab API: Response received', [
                'status' => $response->status(),
                'successful' => $response->successful()
            ]);

            if ($response->failed()) {
                \Log::error('GitLab API: Request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'api_url' => $apiUrl
                ]);
                return response()->json(['error' => 'Не удалось получить коммиты. Проверьте ссылку на репозиторий и права доступа.'], $response->status());
            }

            // Форматируем данные для фронтенда
            $commits = $response->json();
            $formattedCommits = array_map(function($commit) {
                return [
                    'id' => $commit['short_id'],
                    'message' => $commit['title'],
                    'author' => $commit['author_name'],
                    'date' => (new \DateTime($commit['created_at']))->format('d.m.Y H:i'),
                    'url' => $commit['web_url'],
                ];
            }, $commits);

            return response()->json($formattedCommits);

        } catch (\Exception $e) {
            \Log::error('GitLab API: Exception occurred', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Произошла ошибка при запросе к GitLab API.'], 500);
        }
    }
}