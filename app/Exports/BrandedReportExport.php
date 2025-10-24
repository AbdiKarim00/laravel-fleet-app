<?php

namespace App\Exports;

use App\DataTransferObjects\Export\BrandingOptions;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BrandedReportExport implements FromArray, WithHeadings, WithStyles, WithTitle, WithColumnWidths, WithEvents
{
    protected array $data;
    protected string $reportType;
    protected array $options;
    protected ?BrandingOptions $brandingOptions;

    public function __construct(array $data, string $reportType, array $options = [], ?BrandingOptions $brandingOptions = null)
    {
        $this->data = $data;
        $this->reportType = $reportType;
        $this->options = $options;
        $this->brandingOptions = $brandingOptions;
    }

    /**
     * Return array data for export.
     */
    public function array(): array
    {
        return $this->flattenDataForExcel($this->data);
    }

    /**
     * Return headings for the export.
     */
    public function headings(): array
    {
        if (empty($this->data)) {
            return ['No Data Available'];
        }

        $flattened = $this->flattenDataForExcel($this->data);
        
        if (empty($flattened)) {
            return ['No Data Available'];
        }

        return array_keys($flattened[0]);
    }

    /**
     * Return the title for the worksheet.
     */
    public function title(): string
    {
        return ucwords(str_replace('_', ' ', $this->reportType));
    }

    /**
     * Apply styles to the worksheet.
     */
    public function styles(Worksheet $sheet)
    {
        $primaryColor = $this->getPrimaryColor();
        $headerColor = $this->getHeaderColor();
        
        // Style the header row
        $sheet->getStyle('1:1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name' => $this->getPrimaryFont(),
                'size' => $this->getHeaderFontSize(),
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => ltrim($primaryColor, '#')],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        // Style data rows
        $dataRange = 'A2:' . $sheet->getHighestColumn() . $sheet->getHighestRow();
        
        if ($sheet->getHighestRow() > 1) {
            $sheet->getStyle($dataRange)->applyFromArray([
                'font' => [
                    'name' => $this->getPrimaryFont(),
                    'size' => $this->getBaseFontSize(),
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Alternate row colors
            for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
                if ($row % 2 == 0) {
                    $sheet->getStyle("A{$row}:" . $sheet->getHighestColumn() . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => ltrim($headerColor, '#')],
                        ],
                    ]);
                }
            }
        }

        return $sheet;
    }

    /**
     * Define column widths.
     */
    public function columnWidths(): array
    {
        $widths = [];
        $headings = $this->headings();
        
        foreach ($headings as $index => $heading) {
            $column = chr(65 + $index); // A, B, C, etc.
            $widths[$column] = max(15, min(50, strlen($heading) * 1.5));
        }
        
        return $widths;
    }

    /**
     * Register events for additional formatting.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Add title and metadata
                $this->addTitleAndMetadata($sheet);
                
                // Auto-fit columns if enabled
                if ($this->options['auto_width'] ?? true) {
                    foreach (range('A', $sheet->getHighestColumn()) as $column) {
                        $sheet->getColumnDimension($column)->setAutoSize(true);
                    }
                }
                
                // Freeze header row if enabled
                if ($this->options['freeze_header'] ?? true) {
                    $sheet->freezePane('A2');
                }
                
                // Add branding footer
                if ($this->brandingOptions && $this->brandingOptions->footerText) {
                    $this->addBrandingFooter($sheet);
                }
            },
        ];
    }

    /**
     * Add title and metadata to the worksheet.
     */
    protected function addTitleAndMetadata(Worksheet $sheet): void
    {
        // Insert rows at the top for title and metadata
        $sheet->insertNewRowBefore(1, 3);
        
        // Add title
        $sheet->setCellValue('A1', ucfirst(str_replace('_', ' ', $this->reportType)) . ' Report');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => $this->getHeaderFontSize() + 4,
                'color' => ['rgb' => ltrim($this->getPrimaryColor(), '#')],
                'name' => $this->getHeadingFont(),
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        
        // Merge title across columns
        $highestColumn = $sheet->getHighestColumn();
        $sheet->mergeCells("A1:{$highestColumn}1");
        
        // Add generation date
        $sheet->setCellValue('A2', 'Generated on: ' . now()->format('F j, Y \a\t g:i A'));
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => $this->getBaseFontSize() - 1,
                'color' => ['rgb' => '666666'],
                'name' => $this->getPrimaryFont(),
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        $sheet->mergeCells("A2:{$highestColumn}2");
        
        // Add company info if available
        if ($this->brandingOptions && $this->brandingOptions->headerText) {
            $sheet->setCellValue('A3', $this->brandingOptions->headerText);
            $sheet->getStyle('A3')->applyFromArray([
                'font' => [
                    'size' => $this->getBaseFontSize(),
                    'color' => ['rgb' => ltrim($this->getPrimaryColor(), '#')],
                    'name' => $this->getPrimaryFont(),
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ]);
            $sheet->mergeCells("A3:{$highestColumn}3");
        }
    }

    /**
     * Add branding footer to the worksheet.
     */
    protected function addBrandingFooter(Worksheet $sheet): void
    {
        $lastRow = $sheet->getHighestRow() + 2;
        $highestColumn = $sheet->getHighestColumn();
        
        $sheet->setCellValue("A{$lastRow}", $this->brandingOptions->footerText);
        $sheet->getStyle("A{$lastRow}")->applyFromArray([
            'font' => [
                'size' => $this->getBaseFontSize() - 1,
                'color' => ['rgb' => '666666'],
                'name' => $this->getPrimaryFont(),
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        $sheet->mergeCells("A{$lastRow}:{$highestColumn}{$lastRow}");
    }

    /**
     * Flatten nested data for Excel export.
     */
    protected function flattenDataForExcel(array $data): array
    {
        $flattened = [];
        
        foreach ($data as $sectionKey => $sectionData) {
            if (is_array($sectionData) && !empty($sectionData)) {
                // Check if this is a list of similar items
                $firstItem = reset($sectionData);
                
                if (is_array($firstItem) && !empty($firstItem)) {
                    // This is a list of objects/arrays
                    foreach ($sectionData as $index => $item) {
                        if (is_array($item)) {
                            $flatItem = [];
                            foreach ($item as $key => $value) {
                                $flatItem[ucfirst(str_replace('_', ' ', $key))] = is_array($value) ? json_encode($value) : $value;
                            }
                            $flatItem['Section'] = ucwords(str_replace('_', ' ', $sectionKey));
                            $flattened[] = $flatItem;
                        }
                    }
                } else {
                    // This is a simple key-value section
                    foreach ($sectionData as $key => $value) {
                        if (!is_array($value)) {
                            $flattened[] = [
                                'Section' => ucwords(str_replace('_', ' ', $sectionKey)),
                                'Item' => ucwords(str_replace('_', ' ', $key)),
                                'Value' => $value,
                            ];
                        }
                    }
                }
            }
        }
        
        return $flattened;
    }

    /**
     * Get primary color from branding options.
     */
    protected function getPrimaryColor(): string
    {
        return $this->brandingOptions ? $this->brandingOptions->getColor('primary') : '#0066cc';
    }

    /**
     * Get header color from branding options.
     */
    protected function getHeaderColor(): string
    {
        return $this->brandingOptions ? $this->brandingOptions->getColor('background') : '#f8f9fa';
    }

    /**
     * Get primary font from branding options.
     */
    protected function getPrimaryFont(): string
    {
        return $this->brandingOptions ? $this->brandingOptions->getFont('primary') : 'Arial';
    }

    /**
     * Get heading font from branding options.
     */
    protected function getHeadingFont(): string
    {
        return $this->brandingOptions ? $this->brandingOptions->getFont('heading') : 'Arial Bold';
    }

    /**
     * Get base font size from branding options.
     */
    protected function getBaseFontSize(): int
    {
        $size = $this->brandingOptions ? $this->brandingOptions->getFont('size') : null;
        return is_array($size) ? ($size['body'] ?? 11) : 11;
    }

    /**
     * Get header font size from branding options.
     */
    protected function getHeaderFontSize(): int
    {
        $size = $this->brandingOptions ? $this->brandingOptions->getFont('size') : null;
        return is_array($size) ? ($size['heading'] ?? 14) : 14;
    }
}