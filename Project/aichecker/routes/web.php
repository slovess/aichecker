<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GitlabController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\ReportCheckController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth:employee'])->prefix('employee')->name('employee.')->group(function () {
    Route::get('/', [EmployeeController::class, 'index'])->name('index');
    Route::get('/review', [EmployeeController::class, 'review'])->name('review');

    Route::get('/students/{student}/reports/create-and-show', [EmployeeController::class, 'createAndShowReport'])
        ->name('report.createAndShow');

    Route::post('/students/{student}/reports', [EmployeeController::class, 'storeReport'])
        ->name('report.store');

    Route::get('/reports/{report}', [EmployeeController::class, 'showReport'])
        ->name('report.show');

    Route::get('/reports/{report}/check', [ReportCheckController::class, 'show'])
        ->name('report.check.show');
    
    Route::post('/reports/{report}/check', [ReportCheckController::class, 'submitReview'])
        ->name('report.check.submit');

    Route::post('/reports/{report}/analyze', [ReportCheckController::class, 'analyze'])
        ->name('report.check.analyze');
    Route::get('/reports/{report}/analysis-status', [ReportCheckController::class, 'analysisStatus'])
        ->name('report.analysis.status');
        
    Route::get('/reports/{report}/document', [ReportCheckController::class, 'serveDocument'])
        ->name('report.document.serve');
        
    Route::get('/reports/{report}/document/download', [ReportCheckController::class, 'downloadDocument'])
        ->name('report.document.download');

    Route::get('/reports/{report}/pdf', [ReportPdfController::class, 'generate'])
        ->name('employee.report.pdf');
        
    Route::get('/reports/{report}/pdf-preview', [ReportPdfController::class, 'preview'])
        ->name('employee.report.pdf.preview');
});

Route::middleware(['auth:student'])->group(function () {
    Route::get('/student', [StudentController::class, 'index'])->name('student.index');
    Route::post('/student/gitlab-link', [StudentController::class, 'updateGitlabLink'])->name('student.gitlab-link.store');

     Route::get('/student/reports', [StudentController::class, 'getReports'])->name('student.reports'); 
 Route::get('/student/generate-pdf', [StudentController::class, 'generatePDF'])->name('student.generate-pdf');
    Route::get('/gitlab/branches', [GitlabController::class, 'fetchBranches'])->name('gitlab.branches');
    Route::get('/gitlab/commits', [GitlabController::class, 'fetchCommits'])->name('gitlab.commits');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/switch-to-student', function () {
    if (Auth::guard('student')->check()) {
        return redirect()->route('student.index');
    }
    return redirect()->route('login')->with('error', 'Необходимо войти как студент');
})->name('switch.student');

Route::get('/switch-to-employee', function () {
    if (Auth::guard('employee')->check()) {
        return redirect()->route('employee.index');
    }
    return redirect()->route('login')->with('error', 'Необходимо войти как преподаватель');
})->name('switch.employee');

// В routes/web.php
Route::get('/debug-routes-check', function() {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(function($route) {
            return str_contains($route->uri, 'document');
        })
        ->map(function($route) {
            return [
                'method' => $route->methods[0] ?? 'ANY',
                'uri' => $route->uri,
                'name' => $route->action['as'] ?? 'unnamed',
            ];
        })
        ->values();
    
    return response()->json($routes);
});

Route::get('/debug-gitlab-detailed/{student}', function($studentId) {
    $student = \App\Models\Student::find($studentId);
    
    if (!$student) {
        return response()->json(['error' => 'Student not found'], 404);
    }

    try {
        $fetcher = app(\App\Services\GitLabFileFetcher::class);
        $path = $fetcher->fetchDocument($student);
        $tempPath = storage_path('app/temp_clones/' . $student->login);
        $allFiles = [];
        
        if (is_dir($tempPath)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($tempPath, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $relativePath = str_replace($tempPath . '/', '', $file->getPathname());
                    $allFiles[] = $relativePath;
                }
            }
        }
        
        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'login' => $student->login,
                'fullName' => $student->fullName
            ],
            'repository_url' => "https://gitlab.irkat.ru/{$student->login}/kp_v.02.git",
            'document_path' => $path,
            'file_exists' => file_exists($path),
            'file_size' => file_exists($path) ? filesize($path) : 0,
            'all_files_in_repo' => $allFiles,
            'expected_paths' => [
                'Docs/пз.docx',
                'Docs/ПЗ.docx', 
                'docs/пз.docx',
                'пз.docx',
                'ПЗ.docx'
            ]
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'student' => [
                'id' => $student->id,
                'login' => $student->login,
                'fullName' => $student->fullName
            ],
            'repository_url' => "https://gitlab.irkat.ru/{$student->login}/kp_v.02.git"
        ], 404);
    }
});
require __DIR__ . '/auth.php';