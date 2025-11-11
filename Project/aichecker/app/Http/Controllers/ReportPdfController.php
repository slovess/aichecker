<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportPdfController extends Controller
{
    public function generate(Report $report)
    {
        // Загружаем все необходимые данные
        $report->load([
            'student',
            'orderDetails.employee',
            'mistakes.criteria.subsection.section'
        ]);

        // Получаем последнюю проверку
        $latestReview = $report->orderDetails->sortByDesc('created_at')->first();

        // Структурируем данные для PDF
        $pdfData = [
            'report' => $report,
            'student' => $report->student,
            'latestReview' => $latestReview,
            'mistakes' => $this->getStructuredMistakes($report->mistakes),
            'generatedAt' => now()->format('d.m.Y H:i'),
            'statusText' => $this->getStatusText($latestReview->status ?? ''),
        ];

        // Генерируем PDF
        $pdf = PDF::loadView('pdf.report', $pdfData);
        
        // Настройки PDF
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('defaultFont', 'DejaVu Sans');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        $fileName = "Отчет_{$report->student->fullName}_" . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Показывает предпросмотр PDF
     */
    public function preview(Report $report)
    {
        $report->load([
            'student',
            'orderDetails.employee',
            'mistakes.criteria.subsection.section'
        ]);

        $latestReview = $report->orderDetails->sortByDesc('created_at')->first();

        $pdfData = [
            'report' => $report,
            'student' => $report->student,
            'latestReview' => $latestReview,
            'mistakes' => $this->getStructuredMistakes($report->mistakes),
            'generatedAt' => now()->format('d.m.Y H:i'),
            'statusText' => $this->getStatusText($latestReview->status ?? ''),
        ];

        return view('pdf.report', $pdfData);
    }

    /**
     * Структурирует ошибки по разделам
     */
    private function getStructuredMistakes($mistakes)
    {
        $structured = [];

        foreach ($mistakes as $mistake) {
            $sectionName = $mistake->criteria->subsection->section->section_name ?? 'Без раздела';
            $subsectionName = $mistake->criteria->subsection->subsection_name ?? 'Без подраздела';

            if (!isset($structured[$sectionName])) {
                $structured[$sectionName] = [];
            }

            if (!isset($structured[$sectionName][$subsectionName])) {
                $structured[$sectionName][$subsectionName] = [];
            }

            $structured[$sectionName][$subsectionName][] = [
                'criteria' => $mistake->criteria->criteria_name,
                'title' => $mistake->title,
            ];
        }

        return $structured;
    }

    /**
     * Получает текстовое представление статуса
     */
    private function getStatusText($status)
    {
        return match($status) {
            'approved' => 'Одобрено',
            'refinement' => 'На доработку',
            'rejected' => 'Отклонено',
            default => 'Не проверено'
        };
    }
}