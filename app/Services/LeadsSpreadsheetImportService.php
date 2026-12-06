<?php

namespace App\Services;

use App\Models\Lead;
use ZipArchive;

class LeadsSpreadsheetImportService
{
    /**
     * Import leads from an uploaded .xlsx or .csv file into either Admin scope ($tenantId = null)
     * or a specific Agency scope ($tenantId = int).
     *
     * @return array{imported: int, skipped_duplicates: int, skipped_invalid: int, total_rows: int}
     */
    public function import(
        string $filePath,
        ?int $tenantId = null,
        string $defaultSource = Lead::SOURCE_MANUAL,
        ?string $defaultSourceDetail = null,
        bool $skipDuplicates = true,
    ): array {
        $rows = $this->readRows($filePath);
        if (empty($rows)) {
            return ['imported' => 0, 'skipped_duplicates' => 0, 'skipped_invalid' => 0, 'total_rows' => 0];
        }

        // Detect header row & column mapping
        $firstRow = $rows[0];
        $map = $this->detectColumnMap($firstRow, isAdmin: $tenantId === null);
        $hasHeader = ! empty($map);

        // Track informative extra columns (e.g. "עיר", "דירוג Google", "כתובת") so no useful info is lost into thin air!
        $extraNoteColumns = [];
        if ($hasHeader) {
            $mappedIndexes = array_values($map);
            foreach ($firstRow as $colIdx => $headerLabel) {
                $cleanLabel = trim((string) $headerLabel);
                if ($cleanLabel === '' || in_array($colIdx, $mappedIndexes, true)) {
                    continue;
                }
                $lower = mb_strtolower($cleanLabel);
                if (in_array($lower, ['#', 'no', 'no.', 'id', 'index', 'מס', "מס'", 'מספר'], true)) {
                    continue;
                }
                $extraNoteColumns[$colIdx] = $cleanLabel;
            }
        }

        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        // Preload existing leads by normalized phone digits in this scope for duplicate detection & missing-field backfill
        $existingByPhone = [];
        if ($skipDuplicates) {
            $query = Lead::query();
            if ($tenantId === null) {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $tenantId);
            }
            foreach ($query->get(['id', 'phone', 'city', 'notes']) as $existingLead) {
                $digits = $this->phoneCompareKey((string) $existingLead->phone);
                if ($digits !== '' && ! isset($existingByPhone[$digits])) {
                    $existingByPhone[$digits] = $existingLead;
                }
            }
        }

        $imported = 0;
        $skippedDuplicates = 0;
        $skippedInvalid = 0;

        foreach ($dataRows as $row) {
            // Skip completely empty rows
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $parsed = $hasHeader
                ? $this->extractWithMap($row, $map)
                : $this->extractWithoutHeader($row);

            $name = trim((string) ($parsed['name'] ?? ''));
            $agencyName = trim((string) ($parsed['agency_name'] ?? ''));
            $city = trim((string) ($parsed['city'] ?? ''));
            $rawPhone = trim((string) ($parsed['phone'] ?? ''));
            $email = trim((string) ($parsed['email'] ?? ''));

            $phone = $this->normalizeExcelPhone($rawPhone);

            // Require at least a phone OR email + name/agency
            if ($phone === '' && $email === '') {
                $skippedInvalid++;
                continue;
            }

            if ($name === '') {
                $name = $agencyName !== '' ? $agencyName : ($phone !== '' ? $phone : $email);
            }

            $noteParts = [];
            $baseNotes = trim((string) ($parsed['notes'] ?? ''));
            if ($baseNotes !== '') {
                $noteParts[] = $baseNotes;
            }
            foreach ($extraNoteColumns as $colIdx => $colLabel) {
                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val !== '') {
                    $noteParts[] = "{$colLabel}: {$val}";
                }
            }
            $notes = ! empty($noteParts) ? implode(' | ', $noteParts) : null;

            if ($skipDuplicates && $phone !== '') {
                $key = $this->phoneCompareKey($phone);
                if ($key !== '' && isset($existingByPhone[$key])) {
                    $existing = $existingByPhone[$key];
                    if ($existing instanceof Lead) {
                        $backfill = [];
                        if (blank($existing->city) && $city !== '') {
                            $backfill['city'] = mb_substr($city, 0, 120);
                        }
                        if (blank($existing->notes) && $notes !== null) {
                            $backfill['notes'] = $notes;
                        }
                        if ($backfill !== []) {
                            $existing->update($backfill);
                        }
                    }
                    $skippedDuplicates++;
                    continue;
                }
                if ($key !== '') {
                    $existingByPhone[$key] = true;
                }
            }

            $source = $this->resolveSource((string) ($parsed['source'] ?? ''), $defaultSource);
            $sourceDetail = trim((string) ($parsed['source_detail'] ?? '')) ?: $defaultSourceDetail;

            $destination = trim((string) ($parsed['destination'] ?? '')) ?: null;
            $budget = $this->parseNumeric($parsed['budget'] ?? null);
            $passengers = $this->parseInt($parsed['passengers'] ?? null);

            Lead::create([
                'tenant_id' => $tenantId,
                'name' => mb_substr($name, 0, 255),
                'agency_name' => $agencyName !== '' ? mb_substr($agencyName, 0, 255) : null,
                'city' => $city !== '' ? mb_substr($city, 0, 120) : null,
                'phone' => $phone !== '' ? mb_substr($phone, 0, 60) : null,
                'email' => ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? strtolower(mb_substr($email, 0, 255)) : null,
                'status' => Lead::STATUS_NEW,
                'source' => $source,
                'source_detail' => $sourceDetail ? mb_substr($sourceDetail, 0, 255) : null,
                'destination' => $destination ? mb_substr($destination, 0, 255) : null,
                'budget' => $budget,
                'passengers_count' => $passengers,
                'notes' => $notes,
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped_duplicates' => $skippedDuplicates,
            'skipped_invalid' => $skippedInvalid,
            'total_rows' => count($dataRows),
        ];
    }

    /**
     * Generate a clean UTF-8 BOM CSV template that opens directly in Microsoft Excel with proper RTL Hebrew/Arabic text.
     */
    public function buildSampleCsv(bool $isAdmin, string $locale = 'he'): string
    {
        $bom = "\xEF\xBB\xBF";
        $stream = fopen('php://temp', 'r+');

        if ($isAdmin) {
            $headers = match ($locale) {
                'ar' => ['الاسم', 'اسم الوكالة', 'المدينة', 'الهاتف', 'البريد الإلكتروني', 'المصدر', 'الحملة', 'ملاحظات'],
                'en' => ['Name', 'Agency Name', 'City', 'Phone', 'Email', 'Source', 'Campaign', 'Notes'],
                default => ['שם', 'שם סוכנות', 'עיר', 'טלפון', 'אימייל', 'מקור', 'קמפיין', 'הערות'],
            };
            $sample1 = match ($locale) {
                'ar' => ['أحمد خليل', 'سفريات النجوم', 'سخنين', '050-1234567', 'ahmad@stars-travel.com', 'facebook', 'حملة فيسبوك', 'مهتم بعرض توضيحي'],
                'en' => ['David Cohen', 'Skyline Travel', 'Sakhnin', '050-1234567', 'david@skyline.com', 'facebook', 'FB Launch', 'Interested in Pro plan'],
                default => ['דניאל כהן', 'סקיי ליין תיירות', 'סכנין', '050-1234567', 'daniel@skyline.co.il', 'facebook', 'קמפיין פייסבוק', 'מעוניין בהדגמה'],
            };
            $sample2 = match ($locale) {
                'ar' => ['سارة منصور', 'الرحلات الذهبية', 'عرابة', '052-9876543', 'sara@golden-tours.com', 'instagram', 'حملة انستغرام', '3 موظفين'],
                'en' => ['Sara Levi', 'Golden Tours', 'Arraba', '052-9876543', 'sara@goldentours.com', 'instagram', 'IG Campaign', '3 agents'],
                default => ['מיכל לוי', 'גולדן טורס', 'עראבה', '052-9876543', 'michal@goldentours.co.il', 'instagram', 'קמפיין אינסטגרם', '3 עובדים במשרד'],
            };
        } else {
            $headers = match ($locale) {
                'ar' => ['الاسم', 'الهاتف', 'البريد الإلكتروني', 'الوجهة', 'الميزانية', 'عدد المسافرين', 'المصدر', 'ملاحظات'],
                'en' => ['Name', 'Phone', 'Email', 'Destination', 'Budget', 'Passengers', 'Source', 'Notes'],
                default => ['שם', 'טלפון', 'אימייל', 'יעד', 'תקציב', 'נוסעים', 'מקור', 'הערות'],
            };
            $sample1 = match ($locale) {
                'ar' => ['يوسف علي', '050-1234567', 'yousef@example.com', 'دبي', '8500', '4', 'facebook', 'رحلة عائلية 5 ليالي'],
                'en' => ['John Smith', '050-1234567', 'john@example.com', 'Dubai', '8500', '4', 'facebook', '5 nights family trip'],
                default => ['יעל מזרחי', '050-1234567', 'yael@example.com', 'דובאי', '8500', '4', 'facebook', 'טיול משפחתי 5 לילות'],
            };
            $sample2 = match ($locale) {
                'ar' => ['نور حسن', '052-9876543', 'noor@example.com', 'روما', '6200', '2', 'instagram', 'شهر عسل'],
                'en' => ['Emma Green', '052-9876543', 'emma@example.com', 'Rome', '6200', '2', 'instagram', 'Honeymoon'],
                default => ['עומר שמש', '052-9876543', 'omer@example.com', 'רומא', '6200', '2', 'instagram', 'זוגי בסופ"ש'],
            };
        }

        fputcsv($stream, $headers);
        fputcsv($stream, $sample1);
        fputcsv($stream, $sample2);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $bom . (string) $csv;
    }

    /**
     * Read rows from either .xlsx (ZipArchive + XML) or .csv/.txt file.
     *
     * @return array<int, array<int, string>>
     */
    public function readRows(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return [];
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        // Detect real ZIP signature (PK\x03\x04) for .xlsx even if temp filename has no extension
        $magic = (string) file_get_contents($filePath, false, null, 0, 4);
        if ($ext === 'xlsx' || str_starts_with($magic, "PK\x03\x04")) {
            return $this->readXlsxRows($filePath);
        }

        return $this->readCsvRows($filePath);
    }

    /**
     * Native zero-dependency XLSX reader (reads first worksheet + sharedStrings).
     *
     * @return array<int, array<int, string>>
     */
    protected function readXlsxRows(string $filePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        try {
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $ssDoc = @simplexml_load_string($ssXml);
                if ($ssDoc) {
                    foreach ($ssDoc->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $run) {
                                $text .= (string) $run->t;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            // Find the first worksheet (xl/worksheets/sheet1.xml or first sheet*.xml)
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = (string) $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $entryName)) {
                        $sheetXml = $zip->getFromName($entryName);
                        break;
                    }
                }
            }

            if ($sheetXml === false) {
                return [];
            }

            $sheetDoc = @simplexml_load_string($sheetXml);
            if (! $sheetDoc || ! isset($sheetDoc->sheetData)) {
                return [];
            }

            $rows = [];
            foreach ($sheetDoc->sheetData->row as $xmlRow) {
                $rowCells = [];
                $maxCol = -1;

                foreach ($xmlRow->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->columnLettersToIndex($ref) : ($maxCol + 1);
                    if ($colIndex > $maxCol) {
                        $maxCol = $colIndex;
                    }

                    $type = (string) ($cell['t'] ?? '');
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                        if ($value === '' && isset($cell->is->r)) {
                            foreach ($cell->is->r as $run) {
                                $value .= (string) $run->t;
                            }
                        }
                    } else {
                        $value = isset($cell->v) ? (string) $cell->v : '';
                    }

                    $rowCells[$colIndex] = trim($value);
                }

                if ($maxCol >= 0) {
                    $normalized = [];
                    for ($c = 0; $c <= $maxCol; $c++) {
                        $normalized[] = $rowCells[$c] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * Read CSV/TSV rows with automatic UTF-8 BOM stripping, Windows-1255/Hebrew encoding fallback, and delimiter detection.
     *
     * @return array<int, array<int, string>>
     */
    protected function readCsvRows(string $filePath): array
    {
        $raw = (string) file_get_contents($filePath);
        if ($raw === '') {
            return [];
        }

        // Strip UTF-8 BOM
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

        // Convert legacy Windows-1255 (Hebrew Excel CSV) or Windows-1256 (Arabic) to UTF-8 if not valid UTF-8
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $converted = @iconv('WINDOWS-1255', 'UTF-8//IGNORE', $raw);
            if ($converted !== false && $converted !== '') {
                $raw = $converted;
            }
        }

        // Normalize line endings
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $firstLine = strtok($raw, "\n") ?: '';

        // Auto-detect delimiter (, vs ; vs \t)
        $commaCount = substr_count($firstLine, ',');
        $semiCount = substr_count($firstLine, ';');
        $tabCount = substr_count($firstLine, "\t");

        $delimiter = ',';
        if ($tabCount > $commaCount && $tabCount >= $semiCount) {
            $delimiter = "\t";
        } elseif ($semiCount > $commaCount) {
            $delimiter = ';';
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $raw);
        rewind($stream);

        $rows = [];
        while (($line = fgetcsv($stream, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($cell) => trim((string) $cell), $line);
        }
        fclose($stream);

        return $rows;
    }

    protected function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', $cellRef) ?? '';
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * Map spreadsheet header cells to canonical lead fields across Hebrew, Arabic, and English.
     *
     * @param  array<int, string>  $headerRow
     * @return array<string, int>
     */
    protected function detectColumnMap(array $headerRow, bool $isAdmin = false): array
    {
        $aliases = [
            'name' => ['name', 'full_name', 'fullname', 'full name', 'contact', 'lead', 'lead_name', 'owner', 'owner_name', 'שם', 'שם מלא', 'שם הלקוח', 'שם בעל הסוכנות', 'איש קשר', 'الاسم', 'الاسم الكامل', 'اسم العميل', 'اسم'],
            'agency_name' => ['agency', 'agency_name', 'agency name', 'company', 'company_name', 'business', 'office', 'סוכנות', 'שם סוכנות', 'שם הסוכנות', 'עסק', 'שם העסק', 'חברה', 'משרד', 'الوكالة', 'اسم الوكالة', 'الشركة', 'اسم الشركة', 'المكتب'],
            'city' => ['city', 'town', 'location', 'area', 'address', 'עיר', 'יישוב', 'ישוב', 'אזור', 'כתובת', 'المدينة', 'البلدة', 'المنطقة', 'العنوان', 'مدينة'],
            'phone' => ['phone', 'phone_number', 'phone number', 'mobile', 'cell', 'tel', 'telephone', 'whatsapp', 'טלפון', 'נייד', 'פלאפון', 'מספר טלפון', 'וואטסאפ', 'الهاتف', 'رقم الهاتف', 'جوال', 'رقم الجوال', 'موبايل', 'واتساب', 'هاتف'],
            'email' => ['email', 'e-mail', 'mail', 'email_address', 'אימייל', 'מייל', 'דוא"ל', 'דואל', 'כתובת מייל', 'البريد', 'البريد الإلكتروني', 'ايميل', 'إيميل'],
            'source' => ['source', 'channel', 'platform', 'lead_source', 'מקור', 'ערוץ', 'פלטפורמה', 'المصدر', 'القناة'],
            'source_detail' => ['source_detail', 'campaign', 'campaign_name', 'ad', 'ad_name', 'קמפיין', 'שם קמפיין', 'מודעה', 'פירוט מקור', 'الحملة', 'اسم الحملة'],
            'notes' => ['notes', 'note', 'comment', 'comments', 'message', 'details', 'הערות', 'הערה', 'הודעה', 'פרטים', 'ملاحظات', 'ملاحظة', 'تفاصيل'],
        ];

        if (! $isAdmin) {
            $aliases['destination'] = ['destination', 'dest', 'country', 'city', 'יעד', 'מדינה', 'الوجهة', 'الدولة'];
            $aliases['budget'] = ['budget', 'price', 'amount', 'תקציב', 'מחיר', 'الميزانية', 'السعر'];
            $aliases['passengers'] = ['passengers', 'passengers_count', 'pax', 'travelers', 'guests', 'נוסעים', 'מספר נוסעים', 'אנשים', 'المسافرين', 'عدد المسافرين'];
        }

        $map = [];
        foreach ($headerRow as $idx => $rawHeader) {
            $norm = mb_strtolower(trim(preg_replace('/\s+/', ' ', $rawHeader) ?? $rawHeader));
            if ($norm === '') {
                continue;
            }

            foreach ($aliases as $field => $candidates) {
                if (isset($map[$field])) {
                    continue;
                }
                if (in_array($norm, $candidates, true)) {
                    $map[$field] = $idx;
                    break;
                }
            }
        }

        // Secondary substring pass for verbose headers like "מספר טלפון נייד" or "Phone Number (WhatsApp)"
        foreach ($headerRow as $idx => $rawHeader) {
            if (in_array($idx, $map, true)) {
                continue;
            }
            $norm = mb_strtolower(trim($rawHeader));
            if ($norm === '') {
                continue;
            }

            if (! isset($map['phone']) && (str_contains($norm, 'phone') || str_contains($norm, 'טלפון') || str_contains($norm, 'נייד') || str_contains($norm, 'هاتف') || str_contains($norm, 'جوال') || str_contains($norm, 'موبايل'))) {
                $map['phone'] = $idx;
            } elseif (! isset($map['email']) && (str_contains($norm, 'email') || str_contains($norm, 'מייל') || str_contains($norm, 'דוא') || str_contains($norm, 'بريد'))) {
                $map['email'] = $idx;
            } elseif (! isset($map['agency_name']) && (str_contains($norm, 'agency') || str_contains($norm, 'company') || str_contains($norm, 'סוכנות') || str_contains($norm, 'חברה') || str_contains($norm, 'وكالة') || str_contains($norm, 'شركة'))) {
                $map['agency_name'] = $idx;
            } elseif (! isset($map['name']) && (str_contains($norm, 'name') || str_contains($norm, 'שם') || str_contains($norm, 'اسم'))) {
                $map['name'] = $idx;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @return array<string, string>
     */
    protected function extractWithMap(array $row, array $map): array
    {
        $out = [];
        foreach ($map as $field => $idx) {
            $out[$field] = trim((string) ($row[$idx] ?? ''));
        }

        return $out;
    }

    /**
     * Smart fallback for headerless Excel sheets: auto-detects phone, email, and name columns per row.
     *
     * @param  array<int, string>  $row
     * @return array<string, string>
     */
    protected function extractWithoutHeader(array $row): array
    {
        $out = ['name' => '', 'agency_name' => '', 'phone' => '', 'email' => '', 'notes' => ''];
        $textValues = [];

        foreach ($row as $cell) {
            $val = trim((string) $cell);
            if ($val === '') {
                continue;
            }

            if ($out['email'] === '' && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $out['email'] = $val;
            } elseif ($out['phone'] === '' && $this->looksLikePhone($val)) {
                $out['phone'] = $val;
            } else {
                $textValues[] = $val;
            }
        }

        if (isset($textValues[0])) {
            $out['name'] = $textValues[0];
        }
        if (isset($textValues[1])) {
            $out['agency_name'] = $textValues[1];
        }
        if (count($textValues) > 2) {
            $out['notes'] = implode(' | ', array_slice($textValues, 2));
        }

        return $out;
    }

    protected function looksLikePhone(string $val): bool
    {
        $clean = Lead::sanitizePhone($val);
        $digits = preg_replace('/\D+/', '', $clean) ?? '';

        return strlen($digits) >= 8 && strlen($digits) <= 15 && preg_match('/^[+\d\s\-().\/]+$/', $clean) === 1;
    }

    protected function normalizeExcelPhone(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        // Handle Excel scientific notation (e.g. 9.72501E+11) if present
        if (preg_match('/^\d+(\.\d+)?E\+?\d+$/i', trim($raw))) {
            $raw = number_format((float) $raw, 0, '', '');
        }

        $clean = Lead::sanitizePhone($raw);
        $digits = preg_replace('/\D+/', '', $clean) ?? '';

        // Excel strips the leading '0' from Israeli 10-digit numbers (e.g. 501234567 -> 0501234567)
        if (strlen($digits) === 9 && preg_match('/^(5[0-9]|7[2-9])/', $digits) === 1 && ! str_starts_with($clean, '+') && ! str_starts_with($clean, '0')) {
            return '0' . $clean;
        }

        return $clean;
    }

    protected function phoneCompareKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', Lead::sanitizePhone($phone)) ?? '';
        if (str_starts_with($digits, '972') && strlen($digits) >= 11) {
            $digits = '0' . substr($digits, 3);
        }

        return strlen($digits) >= 7 ? $digits : '';
    }

    protected function resolveSource(string $raw, string $default): string
    {
        $norm = strtolower(trim($raw));
        if ($norm === '') {
            return $default;
        }

        return match (true) {
            str_contains($norm, 'facebook') || $norm === 'fb' || str_contains($norm, 'פייסבוק') || str_contains($norm, 'فيسبوك') => Lead::SOURCE_FACEBOOK,
            str_contains($norm, 'instagram') || $norm === 'ig' || str_contains($norm, 'אינסטגרם') || str_contains($norm, 'انست') => Lead::SOURCE_INSTAGRAM,
            str_contains($norm, 'tiktok') || str_contains($norm, 'טיקטוק') => Lead::SOURCE_TIKTOK,
            str_contains($norm, 'google') || str_contains($norm, 'גוגל') || str_contains($norm, 'جوجل') => Lead::SOURCE_GOOGLE,
            str_contains($norm, 'whatsapp') || $norm === 'wa' || str_contains($norm, 'וואטסאפ') || str_contains($norm, 'واتساب') => Lead::SOURCE_WHATSAPP,
            str_contains($norm, 'web') || str_contains($norm, 'אתר') || str_contains($norm, 'موقع') => Lead::SOURCE_WEBSITE,
            str_contains($norm, 'ref') || str_contains($norm, 'המלצה') => Lead::SOURCE_REFERRAL,
            str_contains($norm, 'phone') || str_contains($norm, 'טלפון') => Lead::SOURCE_PHONE,
            default => $default,
        };
    }

    protected function parseNumeric(mixed $val): ?float
    {
        if ($val === null || trim((string) $val) === '') {
            return null;
        }
        $clean = preg_replace('/[^0-9.]/', '', (string) $val) ?? '';

        return is_numeric($clean) ? round((float) $clean, 2) : null;
    }

    protected function parseInt(mixed $val): ?int
    {
        if ($val === null || trim((string) $val) === '') {
            return null;
        }
        $clean = preg_replace('/[^0-9]/', '', (string) $val) ?? '';

        return is_numeric($clean) && (int) $clean > 0 ? (int) $clean : null;
    }
}
