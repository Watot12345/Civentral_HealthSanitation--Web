<?php
/**
 * Shared Caloocan City Barangay Options Partial
 * Covers all 193 Barangays across Districts 1, 2, and 3 (Zones 1 to 16)
 * Source of truth: app/Models/Barangay.php
 */

require_once __DIR__ . '/../../app/Models/Barangay.php';

if (!function_exists('get_caloocan_barangays_grouped')) {
    function get_caloocan_barangays_grouped(): array {
        static $grouped = null;
        if ($grouped !== null) {
            return $grouped;
        }

        $bModel = new Barangay();
        $list = method_exists($bModel, 'all') ? $bModel->all() : $bModel->allForSurveillance();
        if (empty($list)) {
            $list = $bModel->allForSurveillance();
        }

        $grouped = [];
        foreach ($list as $item) {
            $district = (int)($item['district'] ?? 1);
            $region = $item['region'] ?? ($district === 3 ? 'North Caloocan' : 'South Caloocan');
            $zone = $item['zone'] ?? 'Zone 1';
            $groupKey = "District {$district} - {$region} ({$zone})";

            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [];
            }
            $grouped[$groupKey][] = $item;
        }

        return $grouped;
    }
}

if (!function_exists('render_barangay_options')) {
    /**
     * Render HTML <optgroup> and <option> tags for all 193 Caloocan barangays.
     *
     * @param string|null $selectedValue Currently selected value
     * @param string $valueType 'name' (preserves item name / full name), 'short_name' (e.g. "Barangay 1", "Barangay 176-A"), 'number' (1..193)
     * @return string
     */
    function render_barangay_options(?string $selectedValue = null, string $valueType = 'name'): string {
        $grouped = get_caloocan_barangays_grouped();
        $html = '';
        $selTrim = trim((string)($selectedValue ?? ''));

        foreach ($grouped as $groupLabel => $items) {
            $html .= '<optgroup label="' . htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            foreach ($items as $item) {
                $fullName = $item['name'];
                $bNo = $item['barangay_no'];

                // Short canonical name e.g. "Barangay 1" or "Barangay 176-A"
                if (preg_match('/^Barangay\s+(\d+(?:-[A-F])?)/i', $fullName, $m)) {
                    $shortName = $m[0];
                } else {
                    $shortName = "Barangay {$bNo}";
                }

                if ($valueType === 'number') {
                    $val = (string)$bNo;
                } elseif ($valueType === 'short_name') {
                    $val = $shortName;
                } else {
                    // Default 'name': use shortName for 1-164, and preserve shortName or fullName as needed
                    // In DB records, many are saved as "Barangay 1", "Barangay 176-A", etc.
                    $val = $shortName;
                }

                $isSelected = false;
                if ($selTrim !== '') {
                    if (
                        strcasecmp($selTrim, $val) === 0 ||
                        strcasecmp($selTrim, $shortName) === 0 ||
                        strcasecmp($selTrim, $fullName) === 0 ||
                        $selTrim === (string)$bNo
                    ) {
                        $isSelected = true;
                    }
                }

                $selectedAttr = $isSelected ? ' selected' : '';
                $dataZone = htmlspecialchars($item['zone'] ?? '', ENT_QUOTES, 'UTF-8');
                $dataDistrict = htmlspecialchars((string)($item['district'] ?? ''), ENT_QUOTES, 'UTF-8');

                $html .= '    <option value="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '" data-fullname="' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . '" data-short="' . htmlspecialchars($shortName, ENT_QUOTES, 'UTF-8') . '" data-zone="' . $dataZone . '" data-district="' . $dataDistrict . '"' . $selectedAttr . '>' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . '</option>' . "\n";
            }
            $html .= '</optgroup>' . "\n";
        }

        return $html;
    }
}

// When included directly with $barangaySelectRender = true or $barangaySelectMode = 'options_only'
if (!empty($barangaySelectRender) || (isset($barangaySelectMode) && $barangaySelectMode === 'options_only')) {
    echo render_barangay_options($selectedBarangayValue ?? '', $barangayValueType ?? 'name');
}
