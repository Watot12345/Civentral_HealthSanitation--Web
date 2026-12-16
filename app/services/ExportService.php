<?php
namespace App\Services;

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ExportService
{
    /**
     * Sanitize cell values against CSV/Formula Injection attacks.
     * Prefixes strings starting with =, +, -, @, or tab/CR with a single quote.
     */
    public static function sanitizeCellValue(mixed $val): mixed
    {
        if (!is_string($val)) {
            return $val;
        }

        if ($val === '') {
            return $val;
        }

        // Check raw first char for tab or carriage return
        if ($val[0] === "\t" || $val[0] === "\r" || $val[0] === "\n") {
            return "'" . $val;
        }

        // Check trimmed (space-only trim) for formula triggers =, +, -, @
        $trimmed = ltrim($val, " ");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
            return "'" . $val;
        }

        return $val;
    }

    /**
     * Compute real data-driven analytics from report headers & rows for KPI summary and charts.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     * @return array<string, mixed>
     */
    public static function computeReportAnalytics(array $headers, array $rows): array
    {
        $total = count($rows);
        $statusIdx = null;
        $categoryIdx = null;
        $statusLabel = 'Status';
        $categoryLabel = 'Category';

        foreach ($headers as $idx => $h) {
            $norm = strtolower(trim((string)$h));
            if ($statusIdx === null && preg_match('/status|result|outcome|severity|classification/', $norm)) {
                $statusIdx = $idx;
                $statusLabel = (string)$h;
            } elseif ($categoryIdx === null && preg_match('/barangay|category|type|disease|department|vaccine|service|gender|priority/', $norm)) {
                $categoryIdx = $idx;
                $categoryLabel = (string)$h;
            }
        }

        $statusCounts = [];
        $categoryCounts = [];
        $positiveCount = 0;
        $positiveKeywords = ['approved', 'completed', 'active', 'passed', 'compliant', 'confirmed', 'paid', 'resolved', 'cleared', 'verified', 'normal', 'served', 'filled', 'good'];

        foreach ($rows as $row) {
            $rowArr = array_values((array)$row);
            if ($statusIdx !== null && array_key_exists($statusIdx, $rowArr)) {
                $val = trim((string)($rowArr[$statusIdx] ?? ''));
                $key = $val !== '' ? $val : 'Unspecified';
                $statusCounts[$key] = ($statusCounts[$key] ?? 0) + 1;

                $lowerVal = strtolower($key);
                foreach ($positiveKeywords as $kw) {
                    if (str_contains($lowerVal, $kw)) {
                        $positiveCount++;
                        break;
                    }
                }
            }
            if ($categoryIdx !== null && array_key_exists($categoryIdx, $rowArr)) {
                $val = trim((string)($rowArr[$categoryIdx] ?? ''));
                $key = $val !== '' ? $val : 'Unspecified';
                $categoryCounts[$key] = ($categoryCounts[$key] ?? 0) + 1;
            }
        }

        arsort($statusCounts);
        arsort($categoryCounts);

        $topStatus = !empty($statusCounts) ? (string)array_key_first($statusCounts) : 'N/A';
        $topCategory = !empty($categoryCounts) ? (string)array_key_first($categoryCounts) : 'N/A';
        $positiveRate = ($total > 0 && $statusIdx !== null) ? round(($positiveCount / $total) * 100, 1) : null;

        return [
            'total_records' => $total,
            'status_label' => $statusLabel,
            'status_counts' => $statusCounts,
            'category_label' => $categoryLabel,
            'category_counts' => $categoryCounts,
            'top_status' => $topStatus,
            'top_category' => $topCategory,
            'positive_count' => $positiveCount,
            'positive_rate' => $positiveRate,
        ];
    }

    /**
     * Render a crisp horizontal bar chart as a base64 PNG data URI via PHP GD.
     * Returns null cleanly if GD is unavailable or $counts is empty.
     *
     * @param array<string, int> $counts
     */
    public static function renderChartPngDataUri(array $counts, string $chartTitle = 'Distribution'): ?string
    {
        if (empty($counts) || !function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return null;
        }

        $items = array_slice($counts, 0, 8, true);
        $countItems = count($items);
        $maxVal = max(1, (int)max($items));
        $totalVal = max(1, (int)array_sum($items));

        $width = 520;
        $rowHeight = 28;
        $topPad = 40;
        $bottomPad = 18;
        $height = $topPad + ($countItems * $rowHeight) + $bottomPad;

        $img = @imagecreatetruecolor($width, $height);
        if ($img === false) {
            return null;
        }

        $bg = imagecolorallocate($img, 255, 255, 255);
        $border = imagecolorallocate($img, 226, 232, 240);
        $titleColor = imagecolorallocate($img, 23, 107, 135);
        $textColor = imagecolorallocate($img, 30, 41, 59);
        $mutedColor = imagecolorallocate($img, 100, 116, 139);
        $trackColor = imagecolorallocate($img, 241, 245, 249);
        $palette = [
            imagecolorallocate($img, 23, 107, 135),
            imagecolorallocate($img, 14, 165, 233),
            imagecolorallocate($img, 16, 185, 129),
            imagecolorallocate($img, 245, 158, 11),
            imagecolorallocate($img, 239, 68, 68),
            imagecolorallocate($img, 99, 102, 241),
            imagecolorallocate($img, 20, 184, 166),
            imagecolorallocate($img, 100, 116, 139),
        ];

        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);
        imagerectangle($img, 0, 0, $width - 1, $height - 1, $border);

        imagestring($img, 4, 14, 10, substr($chartTitle, 0, 56), $titleColor);
        imageline($img, 14, 30, $width - 14, 30, $border);

        $labelWidth = 150;
        $barStartX = $labelWidth + 14;
        $barMaxWidth = $width - $barStartX - 88;

        $i = 0;
        foreach ($items as $label => $val) {
            $y = $topPad + ($i * $rowHeight);
            $shortLabel = strlen((string)$label) > 20 ? substr((string)$label, 0, 18) . '..' : (string)$label;
            imagestring($img, 2, 14, $y + 5, $shortLabel, $textColor);

            // Track background
            imagefilledrectangle($img, $barStartX, $y + 3, $barStartX + $barMaxWidth, $y + 18, $trackColor);

            // Filled bar
            $barWidth = (int)max(4, round(($val / $maxVal) * $barMaxWidth));
            $barColor = $palette[$i % count($palette)];
            imagefilledrectangle($img, $barStartX, $y + 3, $barStartX + $barWidth, $y + 18, $barColor);

            // Value & percentage
            $pct = round(($val / $totalVal) * 100, 1);
            $valText = sprintf('%d (%.0f%%)', $val, $pct);
            imagestring($img, 2, $barStartX + $barMaxWidth + 8, $y + 5, $valText, $mutedColor);

            $i++;
        }

        ob_start();
        imagepng($img);
        $pngBinary = ob_get_clean();
        imagedestroy($img);

        if (!is_string($pngBinary) || $pngBinary === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($pngBinary);
    }

    /**
     * Build Official LGU Health & Sanitation HTML document for PDF rendering
     * including letterhead, Executive Summary KPIs, GD PNG charts, data table, and Signatory block.
     *
     * @param array<string, mixed> $data ['headers' => [...], 'rows' => [...]]
     * @param array<string, mixed> $meta Optional ['date_from', 'date_to', 'prepared_by', 'control_no']
     */
    public static function buildPdfHtml(array $data, string $title = 'Report', int $maxRows = 1000, array $meta = []): string
    {
        $headers = $data['headers'] ?? [];
        $allRows = $data['rows'] ?? [];
        $totalRows = count($allRows);
        $truncated = false;
        $rows = $allRows;
        if ($totalRows > $maxRows) {
            $rows = array_slice($allRows, 0, $maxRows);
            $truncated = true;
        }

        $analytics = self::computeReportAnalytics($headers, $allRows);
        $statusChart = !empty($analytics['status_counts'])
            ? self::renderChartPngDataUri($analytics['status_counts'], $analytics['status_label'] . ' Distribution')
            : null;
        $categoryChart = !empty($analytics['category_counts'])
            ? self::renderChartPngDataUri($analytics['category_counts'], 'Top ' . $analytics['category_label'] . ' Breakdown')
            : null;

        $dateFrom = trim((string)($meta['date_from'] ?? ''));
        $dateTo = trim((string)($meta['date_to'] ?? ''));
        $periodLabel = ($dateFrom !== '' || $dateTo !== '')
            ? (($dateFrom !== '' ? $dateFrom : 'Start') . ' to ' . ($dateTo !== '' ? $dateTo : date('Y-m-d')))
            : ('As of ' . date('F d, Y'));
        $preparedBy = trim((string)($meta['prepared_by'] ?? ($_SESSION['full_name'] ?? $_SESSION['user_full_name'] ?? 'Authorized LGU Staff')));
        $controlNo = trim((string)($meta['control_no'] ?? ('CHD-RPT-' . date('Ymd-His'))));

        $html = '<!doctype html><html><head><meta charset="utf-8">';
        $html .= '<style>
            @page { margin: 22px 24px; }
            body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; }
            .letterhead { text-align: center; border-bottom: 2.5px solid #176B87; padding-bottom: 10px; margin-bottom: 12px; }
            .letterhead .republic { font-size: 9px; color: #475569; letter-spacing: 0.08em; text-transform: uppercase; }
            .letterhead .lgu { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; text-transform: uppercase; }
            .letterhead .dept { font-size: 11px; font-weight: bold; color: #176B87; margin-top: 2px; text-transform: uppercase; }
            .letterhead .report-title { font-size: 13px; font-weight: bold; color: #0F4A5E; margin-top: 8px; }
            .letterhead .meta { margin-top: 4px; font-size: 8.5px; color: #64748b; }
            .section-title { font-size: 10.5px; font-weight: bold; color: #176B87; text-transform: uppercase; letter-spacing: 0.05em; border-left: 3px solid #176B87; padding-left: 6px; margin: 12px 0 8px; }
            .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 10px; }
            .kpi-card { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 10px; text-align: left; vertical-align: top; }
            .kpi-label { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: bold; }
            .kpi-value { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 3px; }
            .kpi-sub { font-size: 8px; color: #475569; margin-top: 2px; }
            .charts-table { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px 10px; }
            .chart-cell { width: 50%; vertical-align: top; text-align: center; }
            .chart-img { width: 100%; height: auto; border: 1px solid #e2e8f0; border-radius: 4px; }
            .warning { background-color: #fef3c7; color: #92400e; padding: 6px 8px; font-size: 8.5px; border-radius: 4px; margin-bottom: 8px; border: 1px solid #fde68a; }
            table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
            table.data-table th { background-color: #176B87; color: #ffffff; padding: 5px 6px; font-size: 8.5px; text-align: left; border: 1px solid #176B87; }
            table.data-table td { padding: 4.5px 6px; border: 1px solid #cbd5e1; font-size: 8.5px; }
            table.data-table tr:nth-child(even) { background-color: #f8fafc; }
            .signatory-table { width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; }
            .signatory-cell { width: 33.33%; vertical-align: top; padding: 6px 12px 0 0; }
            .sig-label { font-size: 8.5px; color: #475569; margin-bottom: 24px; }
            .sig-line { border-top: 1px solid #334155; padding-top: 4px; font-size: 9px; font-weight: bold; color: #0f172a; }
            .sig-role { font-size: 8px; color: #64748b; }
            .footer-note { margin-top: 14px; padding-top: 6px; border-top: 1px solid #e2e8f0; font-size: 7.5px; color: #64748b; text-align: center; }
        </style></head><body>';

        // 1. Official LGU Letterhead
        $html .= '<div class="letterhead">';
        $html .= '<div class="republic">Republic of the Philippines</div>';
        $html .= '<div class="lgu">City Government of Caloocan</div>';
        $html .= '<div class="dept">City Health Department &mdash; Health &amp; Sanitation Management</div>';
        $html .= '<div class="report-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '<div class="meta">Reporting Period: ' . htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8')
            . ' | Control No.: ' . htmlspecialchars($controlNo, ENT_QUOTES, 'UTF-8')
            . ' | Generated: ' . date('Y-m-d H:i:s') . '</div>';
        $html .= '</div>';

        // 2. Executive Summary KPI Cards
        $html .= '<div class="section-title">Executive Summary</div>';
        $html .= '<table class="kpi-table"><tr>';
        $html .= '<td class="kpi-card" style="width:25%;"><div class="kpi-label">Total Records</div><div class="kpi-value">' . number_format($totalRows) . '</div><div class="kpi-sub">Included in this report</div></td>';
        $rateText = $analytics['positive_rate'] !== null ? ($analytics['positive_rate'] . '%') : 'N/A';
        $html .= '<td class="kpi-card" style="width:25%;"><div class="kpi-label">Completion / Compliance</div><div class="kpi-value">' . htmlspecialchars($rateText, ENT_QUOTES, 'UTF-8') . '</div><div class="kpi-sub">' . (int)$analytics['positive_count'] . ' positive status record(s)</div></td>';
        $html .= '<td class="kpi-card" style="width:25%;"><div class="kpi-label">Top ' . htmlspecialchars($analytics['status_label'], ENT_QUOTES, 'UTF-8') . '</div><div class="kpi-value" style="font-size:12px;">' . htmlspecialchars($analytics['top_status'], ENT_QUOTES, 'UTF-8') . '</div><div class="kpi-sub">' . count($analytics['status_counts']) . ' distinct value(s)</div></td>';
        $html .= '<td class="kpi-card" style="width:25%;"><div class="kpi-label">Top ' . htmlspecialchars($analytics['category_label'], ENT_QUOTES, 'UTF-8') . '</div><div class="kpi-value" style="font-size:12px;">' . htmlspecialchars($analytics['top_category'], ENT_QUOTES, 'UTF-8') . '</div><div class="kpi-sub">' . count($analytics['category_counts']) . ' group(s)</div></td>';
        $html .= '</tr></table>';

        // 3. Visual Charts Section
        if ($statusChart !== null || $categoryChart !== null) {
            $html .= '<div class="section-title">Graphical Breakdown</div>';
            $html .= '<table class="charts-table"><tr>';
            if ($statusChart !== null) {
                $colWidth = $categoryChart !== null ? '50%' : '100%';
                $html .= '<td class="chart-cell" style="width:' . $colWidth . ';"><img class="chart-img" src="' . $statusChart . '" alt="Status Distribution Chart"></td>';
            }
            if ($categoryChart !== null) {
                $colWidth = $statusChart !== null ? '50%' : '100%';
                $html .= '<td class="chart-cell" style="width:' . $colWidth . ';"><img class="chart-img" src="' . $categoryChart . '" alt="Category Breakdown Chart"></td>';
            }
            $html .= '</tr></table>';
        }

        if ($truncated) {
            $html .= '<div class="warning"><strong>Notice:</strong> Detailed table output was capped to the first ' . $maxRows . ' of ' . number_format($totalRows) . ' records to prevent rendering timeouts. Summary KPIs and charts reflect all records.</div>';
        }

        // 4. Detailed Data Table
        $html .= '<div class="section-title">Detailed Record Register</div>';
        $html .= '<table class="data-table"><thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th>' . htmlspecialchars((string)$h, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        if (empty($rows)) {
            $colSpan = max(1, count($headers));
            $html .= '<tr><td colspan="' . $colSpan . '" style="text-align:center;color:#64748b;padding:12px;">No records found for the selected reporting criteria.</td></tr>';
        } else {
            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($row as $col) {
                    $html .= '<td>' . htmlspecialchars((string)($col ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                }
                $html .= '</tr>';
            }
        }
        $html .= '</tbody></table>';

        // 5. Official LGU Signatory & Certification Block
        $html .= '<table class="signatory-table"><tr>';
        $html .= '<td class="signatory-cell"><div class="sig-label">Prepared by:</div><div class="sig-line">' . htmlspecialchars($preparedBy, ENT_QUOTES, 'UTF-8') . '</div><div class="sig-role">Reporting Officer / LGU Staff</div></td>';
        $html .= '<td class="signatory-cell"><div class="sig-label">Reviewed by:</div><div class="sig-line">&nbsp;</div><div class="sig-role">Division Chief / Unit Supervisor</div></td>';
        $html .= '<td class="signatory-cell"><div class="sig-label">Approved by:</div><div class="sig-line">&nbsp;</div><div class="sig-role">City Health Officer / Department Head</div></td>';
        $html .= '</tr></table>';

        $html .= '<div class="footer-note">CONFIDENTIAL &mdash; Generated by Civentral Health &amp; Sanitation ERP. Protected under Republic Act No. 10173 (RA 10173 &mdash; Data Privacy Act of 2012). Unauthorized reproduction or disclosure is prohibited.</div>';
        $html .= '</body></html>';

        return $html;
    }

    /**
     * Compile the official graphical LGU report into raw PDF bytes via Dompdf.
     *
     * @param array<string, mixed> $data ['headers' => [...], 'rows' => [...]]
     * @param array<string, mixed> $meta
     */
    public static function renderPdfBytes(array $data, string $title = 'Report', int $maxRows = 1000, array $meta = []): string
    {
        $html = self::buildPdfHtml($data, $title, $maxRows, $meta);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        return (string)$dompdf->output();
    }

    /**
     * Generate & stream PDF download via Dompdf
     *
     * @param array $data ['headers' => [...], 'rows' => [...]]
     * @param array $meta Optional metadata ['date_from', 'date_to', 'prepared_by', 'control_no']
     */
    public static function toPdf(array $data, string $title = 'Report', string $filename = 'report.pdf', int $maxRows = 1000, array $meta = []): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        $output = self::renderPdfBytes($data, $title, $maxRows, $meta);

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($output));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        echo $output;
        flush();
        exit;
    }

    /**
     * Generate & stream Excel (.xlsx) download via PhpSpreadsheet
     */
    public static function toExcel(array $data, string $title = 'Report', string $filename = 'report.xlsx'): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr(preg_replace('/[\\\\\\/?*\\[\\]:]/', '', $title), 0, 31));

        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];

        // Title Header
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('176B87');
        $sheet->setCellValue('A2', 'Generated: ' . date('Y-m-d H:i:s') . ' | Caloocan Health & Sanitation Management');
        $sheet->getStyle('A2')->getFont()->setSize(9)->setItalic(true);

        // Header Row
        $colIndex = 1;
        foreach ($headers as $h) {
            $sheet->setCellValue([$colIndex, 4], (string)$h);
            $colIndex++;
        }
        $lastCol = $colIndex > 1 ? $colIndex - 1 : 1;
        $sheet->getStyle([1, 4, $lastCol, 4])->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '176B87']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Data Rows with formula injection prevention
        $rowIndex = 5;
        foreach ($rows as $row) {
            $colIdx = 1;
            foreach ($row as $val) {
                $sanitized = self::sanitizeCellValue($val);
                $sheet->setCellValue([$colIdx, $rowIndex], $sanitized);
                $colIdx++;
            }
            $rowIndex++;
        }

        foreach (range(1, $lastCol) as $c) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        flush();
        exit;
    }

    /**
     * Generate & stream CSV download with UTF-8 BOM & formula injection prevention
     */
    public static function toCsv(array $data, string $filename = 'report.csv', bool $exitAfter = true): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

        $headers = $data['headers'] ?? [];
        if (!empty($headers)) {
            $sanitizedHeaders = array_map([self::class, 'sanitizeCellValue'], $headers);
            fputcsv($out, $sanitizedHeaders);
        }

        foreach ($data['rows'] ?? [] as $row) {
            $sanitizedRow = array_map([self::class, 'sanitizeCellValue'], (array)$row);
            fputcsv($out, $sanitizedRow);
        }

        fclose($out);
        if ($exitAfter) {
            flush();
            exit;
        }
    }

    /**
     * Render pre-built visual HTML (chart images, tables, AI summary) to PDF via Dompdf.
     * Used when the client sends a complete HTML document for PDF conversion.
     */
    public static function htmlToPdf(string $html, string $title = 'Report', string $filename = 'report.pdf'): void
    {
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');

        while (ob_get_level()) {
            ob_end_clean();
        }

        // Limit HTML payload size to prevent abuse (10MB max to accommodate embedded chart data URIs)
        if (strlen($html) > 10 * 1024 * 1024) {
            throw new \RuntimeException('HTML payload too large for PDF generation.');
        }

        // Convert HTTP/relative image URLs pointing to local assets (/assets/...) to base64 Data URIs directly from disk.
        // This avoids Apache loopback deadlocks when Dompdf attempts file_get_contents('http://localhost/...') on XAMPP.
        $projectRoot = realpath(__DIR__ . '/../../');
        $html = preg_replace_callback('/<img[^>]+src=["\']([^"\']+)["\']/i', function ($matches) use ($projectRoot) {
            $fullTag = $matches[0];
            $src = $matches[1];

            // Leave base64 data URIs untouched
            if (str_starts_with($src, 'data:')) {
                return $fullTag;
            }

            if (stripos($src, '/assets/') !== false) {
                $parsedPath = parse_url($src, PHP_URL_PATH) ?? '';
                if ($parsedPath) {
                    $cleanRel = ltrim($parsedPath, '/');
                    $projectName = basename($projectRoot);
                    if (str_starts_with($cleanRel, $projectName . '/')) {
                        $cleanRel = substr($cleanRel, strlen($projectName) + 1);
                    }
                    $filePath = $projectRoot . '/' . $cleanRel;
                    if (file_exists($filePath)) {
                        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'jpg', 'jpeg' => 'image/jpeg',
                            'gif'        => 'image/gif',
                            'svg'        => 'image/svg+xml',
                            default      => 'image/png',
                        };
                        $base64 = base64_encode(file_get_contents($filePath));
                        return str_replace($src, "data:{$mime};base64,{$base64}", $fullTag);
                    }
                }
            }

            return $fullTag;
        }, $html);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', true);

        $output = '';
        try {
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $output = $dompdf->output();
        } catch (\Throwable $e) {
            error_log('Primary Dompdf render failed: ' . $e->getMessage() . '. Attempting fallback without <img> tags.');
            $strippedHtml = preg_replace('/<img[^>]*>/i', '<div style="padding:10px;border:1px dashed #cbd5e1;text-align:center;color:#64748b;font-size:9px;margin:8px 0;background:#f8fafc;border-radius:4px;">[Chart graphical visualization]</div>', $html);
            try {
                $fallbackDompdf = new Dompdf($options);
                $fallbackDompdf->loadHtml($strippedHtml);
                $fallbackDompdf->setPaper('A4', 'portrait');
                $fallbackDompdf->render();
                $output = $fallbackDompdf->output();
            } catch (\Throwable $fallbackEx) {
                throw new \RuntimeException('PDF generation error: ' . $fallbackEx->getMessage(), 0, $fallbackEx);
            }
        }

        if (empty($output) || strlen($output) === 0) {
            throw new \RuntimeException('Generated PDF document payload is empty.');
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($output));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        echo $output;
        flush();
        exit;
    }

    /**
     * Generate & stream Word (.doc) download
     */
    public static function toWord(array $data, string $title = 'Report', string $filename = 'report.doc'): void
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta charset="utf-8"><title>' . htmlspecialchars($title) . '</title>';
        $html .= '<style>
            body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #333333; margin: 20px; }
            h1 { color: #176B87; font-size: 18pt; margin-bottom: 4px; }
            h2 { color: #0F4A5E; font-size: 14pt; margin-top: 0; }
            .meta { font-size: 9pt; color: #666666; margin-bottom: 16px; border-bottom: 2px solid #176B87; padding-bottom: 8px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background-color: #176B87; color: #ffffff; padding: 8px; font-weight: bold; border: 1px solid #176B87; text-align: left; font-size: 10pt; }
            td { padding: 8px; border: 1px solid #dddddd; font-size: 10pt; }
            tr:nth-child(even) { background-color: #f9f9f9; }
        </style></head><body>';
        $html .= '<h1>Health & Sanitation Management — Caloocan City</h1>';
        $html .= '<h2>' . htmlspecialchars($title) . '</h2>';
        $html .= '<div class="meta">Generated: ' . date('Y-m-d H:i:s') . ' | Executive Report</div>';
        $html .= '<table><thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th>' . htmlspecialchars((string)$h) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $col) {
                $html .= '<td>' . htmlspecialchars((string)($col ?? '')) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        header('Content-Type: application/msword');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo $html;
        exit;
    }
}
