<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class DocxToPdfConverter
{
    public function convert($docxPath)
    {
        try {
            $pdfPath = storage_path('app/temp/' . uniqid() . '.pdf');
            
            // Создаем простой PDF с информацией о документе
            $pdf = new \FPDF();
            $pdf->AddPage();
            $pdf->SetFont('Arial', 'B', 16);
            $pdf->Cell(0, 10, 'Документ для проверки', 0, 1, 'C');
            $pdf->Ln(10);
            
            $pdf->SetFont('Arial', '', 12);
            $pdf->MultiCell(0, 10, "Это временное представление документа.\n\nОригинальный DOCX файл можно скачать по ссылке в интерфейсе проверки.\n\nФайл: " . basename($docxPath));
            
            $pdf->Output($pdfPath, 'F');
            
            return $pdfPath;
            
        } catch (\Exception $e) {
            Log::error('PDF creation failed: ' . $e->getMessage());
            return $this->createSimplePdf();
        }
    }
    
    private function createSimplePdf()
    {
        $pdfPath = storage_path('app/temp/' . uniqid() . '.pdf');
        
        $pdf = new \FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Документ временно недоступен', 0, 1, 'C');
        $pdf->Ln(10);
        $pdf->SetFont('Arial', '', 12);
        $pdf->MultiCell(0, 10, "Не удалось загрузить или сконвертировать документ.\n\nПожалуйста, свяжитесь с администратором.");
        
        $pdf->Output($pdfPath, 'F');
        
        return $pdfPath;
    }
}