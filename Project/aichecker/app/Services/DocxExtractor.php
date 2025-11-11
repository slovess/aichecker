<?php
// app/Services/DocxExtractor.php
namespace App\Services;
use PhpOffice\PhpWord\IOFactory;
use RuntimeException;

class DocxExtractor
{
    public function extractText(string $filePath): string
    {
        if (!is_readable($filePath)) { throw new RuntimeException('Файл не читается: ' . $filePath); }
        if (!class_exists(IOFactory::class)) { throw new RuntimeException('Класс PhpOffice\PhpWord\IOFactory не найден. Установите зависимость: composer require phpoffice/phpword'); }
        
        $phpWord = IOFactory::load($filePath);
        $text = '';
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                } elseif (method_exists($element, 'getRows')) { // Table
                    foreach ($element->getRows() as $row) {
                        foreach ($row->getCells() as $cell) {
                            $cellText = '';
                            foreach ($cell->getElements() as $cellElement) {
                                if (method_exists($cellElement, 'getText')) {
                                    $cellText .= $cellElement->getText();
                                }
                            }
                            $text .= $cellText . "\t";
                        }
                        $text .= "\n";
                    }
                }
            }
        }
        return preg_replace("/\n{2,}/", "\n\n", trim($text));
    }
}