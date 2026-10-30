<?php
/** Spreadsheet template, parsing, and validation for admin studio imports. */

namespace App\Helpers;

use PDO;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;

class StudioImportHelper {
    
    public const MAX_FILE_SIZE = 5_242_880;
    public const MAX_ROWS = 250;

    public const HEADERS = [
        'studio_name', 'email', 'whatsapp', 'phone',
        'address', 'city', 'state', 'pincode', 'category', 'description',
        'facilities', 'amenities', 'equipment', 'rent_per_hour', 'opening_time',
        'closing_time', 'google_map_link', 'is_verified'
    ];
    private const OPTIONAL_HEADERS = ['latitude', 'longitude'];

    public static function createTemplate(array $categories = [], array $facilities = [], array $equipment = []): Spreadsheet {
        $categories = self::cleanOptions($categories ?: StudioDetailsHelper::CATEGORIES);
        $facilities = self::cleanOptions($facilities ?: ['WiFi', 'Air Conditioning', 'Parking', 'Waiting Area', 'Washroom', 'Power Backup', 'Soundproofing', 'Reception', 'Changing Room']);
        $equipment = self::cleanOptions($equipment ?: ['Camera', '4K Camera', 'Tripod', 'Lighting Kit', 'LED Panel Lights', 'Softbox Lights', 'Microphone', 'Wireless Microphone', 'Podcast Microphone', 'Headphones', 'Audio Mixer', 'Speakers', 'Computer', 'Webcam', 'Musical Instruments']);
        $book = new Spreadsheet();
        $studios = $book->getActiveSheet();
        $studios->setTitle('Studios');
        $studios->fromArray(self::HEADERS, null, 'A1');
        $studios->fromArray([
            'Acoustic Room One', 'contact@example.com',
            '+919876543210', '+919876543210', '12 Example Road', 'Jaipur', 'Rajasthan', '302001',
            'Recording Studios', 'Acoustically treated recording room with control booth.',
            'WiFi, AC, Parking', 'Waiting Area', '4K Camera, Wireless Microphone, LED Panel Lights',
            1800, '09:00', '21:00',
            'https://maps.google.com/?q=26.9124,75.7873', 'No'
        ], null, 'A2');
        $studios->fromArray([
            'Podcast Suite Two', 'podcast@example.com',
            '+919876543211', '+919876543211', '45 Sample Street', 'Surat', 'Gujarat', '395003',
            'Podcast Studios', 'A quiet, furnished room for audio and video podcasts.',
            'WiFi, AC', 'Waiting Area, Parking', 'Podcast Microphone, Headphones, Softbox Lights',
            1200, '10:00', '22:00',
            'https://maps.google.com/?q=21.1702,72.8311', 'No'
        ], null, 'A3');
        $studios->freezePane('A2');
        $studios->setAutoFilter('A1:R3');
        $studios->getRowDimension(1)->setRowHeight(30);
        $studios->getStyle('A1:R1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFF8E9']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '30291D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
        ]);
        foreach (range('A', 'R') as $column) {
            $studios->getColumnDimension($column)->setAutoSize(true);
        }
        $studios->getColumnDimension('J')->setWidth(48);
        $studios->getColumnDimension('K')->setWidth(28);
        $studios->getColumnDimension('L')->setWidth(25);
        $studios->getColumnDimension('M')->setWidth(44);
        $studios->getColumnDimension('Q')->setWidth(50);

        // Native Excel validation lists make valid values discoverable. Users can
        // still enter multiple values as comma-separated text in the import cell.
        $options = $book->createSheet();
        $options->setTitle('Dropdown Options');
        foreach ([['Studio categories', $categories], ['Facilities and amenities', $facilities], ['Equipment', $equipment]] as $index => [$title, $values]) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $options->setCellValue($column . '1', $title);
            foreach (array_values($values) as $offset => $value) $options->setCellValue($column . ($offset + 2), $value);
            $lastRow = max(2, count($values) + 1);
            $book->addNamedRange(new NamedRange('StudioImportOptions' . ($index + 1), $options, '$' . $column . '$2:$' . $column . '$' . $lastRow));
            $options->getColumnDimension($column)->setWidth(36);
        }
        $options->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFF8E9']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '30291D']],
        ]);
        foreach (['I' => 'StudioImportOptions1', 'K' => 'StudioImportOptions2', 'L' => 'StudioImportOptions2', 'M' => 'StudioImportOptions3'] as $column => $rangeName) {
            for ($row = 2; $row <= self::MAX_ROWS + 1; $row++) {
                $validation = $studios->getCell($column . $row)->getDataValidation();
                $validation->setType(DataValidation::TYPE_LIST);
                $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
                $validation->setAllowBlank(true);
                $validation->setShowInputMessage(true);
                $validation->setPromptTitle('Choose from the dropdown');
                $validation->setPrompt('Select one value, or enter multiple values separated by commas.');
                $validation->setShowErrorMessage(false);
                // PhpSpreadsheet writes the inverse OOXML flag: true keeps the
                // in-cell dropdown arrow visible (false hides it in Excel/Sheets).
                $validation->setShowDropDown(true);
                $validation->setFormula1('=' . $rangeName);
            }
        }

        $instructions = $book->createSheet();
        $instructions->setTitle('Instructions');
        $instructions->fromArray([
            ['BOOKMYSTUDIO — STUDIO IMPORT INSTRUCTIONS'],
            ['Required fields', 'studio_name, address, city, state, category, rent_per_hour, opening_time, closing_time, google_map_link'],
            ['Undisclosed price', 'In rent_per_hour, enter No, Not disclosed, Not disclosed yet, N/A, or Price on request to list a studio without publishing its rate.'],
            ['Excel columns', 'Keep the exact column headings on the Studios sheet. Do not rename or delete columns.'],
            ['Time format', 'Use 24-hour HH:MM format, for example 09:00 and 21:30. Closing time must be later than opening time.'],
            ['Dropdowns', 'Use the dropdowns in category, facilities, amenities, and equipment. The Dropdown Options sheet lists available choices.'],
            ['Multiple selections', 'Excel dropdowns select one value at a time. To add multiple values, type them in the same cell separated by commas (example: WiFi, Parking, Air Conditioning).'],
            ['Facilities', 'Facilities and amenities use the available facilities list. Existing facilities are reused; missing names are added to the facilities list.'],
            ['Equipment', 'Choose an equipment suggestion or enter comma-separated equipment items. Equipment is saved in the existing equipment field.'],
            ['Boolean fields', 'is_verified accepts Yes, No, 1, or 0. New studios are published immediately.'],
            ['Ownership', 'Owner details are not needed in Excel. Imported studios are owned by the admin account until an admin transfers them to an active Studio Owner from All Studios > More > Transfer ownership.'],
            ['Contact fields', 'email is the studio contact email. whatsapp is preferred for booking contact; phone is used when whatsapp is blank. Admin account contact details are used only when these fields are blank.'],
            ['Location fields', 'Paste a direct Google Maps pin/share URL for the exact studio location. A Google Maps search URL made with /maps/search/?api=1&query=Studio+Address is only a text search and may not identify the exact pin. A saved pin is required for Near Me. Pincode must be six digits.'],
            ['Studio ID', 'Do not add a Studio ID column. The database assigns each imported studio its AUTO_INCREMENT ID.'],
            ['Photos', 'Photos are not embedded in Excel. After importing, name files with the studio mobile number, such as 9876543210.jpg or 9876543210_01.jpg and 9876543210_02.jpg. Studio ID filenames such as 42_01.jpg are also supported. Owners can manage photos from Owner Dashboard > My Studios > Edit.'],
            ['Example rows', 'Example rows contain no owner details because every imported studio starts under the admin account.'],
        ], null, 'A1');
        $instructions->mergeCells('A1:B1');
        $instructions->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFF8E9']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '30291D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
        ]);
        $instructions->getRowDimension(1)->setRowHeight(32);
        $instructions->getColumnDimension('A')->setWidth(23);
        $instructions->getColumnDimension('B')->setWidth(112);
        $instructions->getStyle('A2:A16')->getFont()->setBold(true);
        $instructions->getStyle('A1:B16')->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $instructions->getStyle('B2:B16')->getAlignment()->setWrapText(true);
        for ($row = 2; $row <= 16; $row++) $instructions->getRowDimension($row)->setRowHeight(38);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private static function cleanOptions(array $options): array {
        $clean = [];
        foreach ($options as $option) {
            $value = trim((string)(is_array($option) ? ($option['name'] ?? '') : $option));
            if ($value !== '' && !in_array(mb_strtolower($value), array_map('mb_strtolower', $clean), true)) $clean[] = $value;
        }
        return $clean;
    }

    /** @return array<int, array<string, mixed>> */
    public static function parseAndValidate(string $filePath, PDO $db, ?array $availableCategories = null): array {
        $readerType = IOFactory::identify($filePath);
        if (!in_array($readerType, ['Xlsx', 'Xls'], true)) {
            throw new \InvalidArgumentException('Upload a valid .xlsx or .xls Excel workbook.');
        }

        $reader = IOFactory::createReader($readerType);
        // Keep styles so getFormattedValue() returns Excel time and date values
        // as users see them (for example, 0.375 formatted as 09:00).
        $reader->setReadDataOnly(false);
        $workbook = $reader->load($filePath);
        $sheet = null;
        foreach ($workbook->getAllSheets() as $candidate) {
            if (strtolower(trim($candidate->getTitle())) === 'studios') {
                $sheet = $candidate;
                break;
            }
        }
        // Accept spreadsheets whose data tab has a custom name (for example,
        // "Jaipur Studios") by locating the sheet that has the import headers.
        if (!$sheet) {
            foreach ($workbook->getAllSheets() as $candidate) {
                $candidateHeaders = [];
                $candidateLastColumn = Coordinate::columnIndexFromString($candidate->getHighestDataColumn());
                for ($column = 1; $column <= $candidateLastColumn; $column++) {
                    $candidateHeaders[] = strtolower(trim((string)$candidate->getCell(Coordinate::stringFromColumnIndex($column) . '1')->getValue()));
                }
                if (!array_diff(self::HEADERS, $candidateHeaders)) {
                    $sheet = $candidate;
                    break;
                }
            }
        }
        if (!$sheet) {
            $workbook->disconnectWorksheets();
            throw new \InvalidArgumentException('Could not find a studio data sheet. Add the required import columns in the first row, or use the sample template.');
        }

        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $acceptedHeaders = array_merge(self::HEADERS, self::OPTIONAL_HEADERS, ['owner_name', 'owner_email', 'owner_password', 'is_approved']);
        if ($highestRow - 1 > self::MAX_ROWS) {
            $workbook->disconnectWorksheets();
            throw new \InvalidArgumentException('A single upload can contain at most ' . self::MAX_ROWS . ' studio rows.');
        }

        $headerIndexes = [];
        for ($column = 1; $column <= $highestColumn; $column++) {
            $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($column) . '1');
            $header = strtolower(trim((string)$cell->getValue()));
            if ($header !== '') {
                if (!in_array($header, $acceptedHeaders, true)) {
                    $workbook->disconnectWorksheets();
                    throw new \InvalidArgumentException('Unexpected column "' . $header . '" was found. Remove image, image URL, ID, and other unsupported columns.');
                }
                $headerIndexes[$header] = $column;
            }
        }
        $missingHeaders = array_values(array_diff(self::HEADERS, array_keys($headerIndexes)));
        if ($missingHeaders) {
            $workbook->disconnectWorksheets();
            throw new \InvalidArgumentException('Missing required column headings: ' . implode(', ', $missingHeaders) . '. Use the sample template.');
        }

        $sheetRows = [];
        $mapLinks = [];
        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $values = [];
            $formulaFields = [];
            foreach (array_merge(self::HEADERS, self::OPTIONAL_HEADERS) as $header) {
                if (!isset($headerIndexes[$header])) continue;
                $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($headerIndexes[$header]) . $rowNumber);
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $formulaFields[] = $header;
                    $values[$header] = '';
                    continue;
                }
                $raw = $cell->getValue();
                if ($raw === null || $raw === '') {
                    $values[$header] = '';
                } else {
                    $values[$header] = trim($cell->getFormattedValue());
                }
            }
            if (!array_filter($values, static fn($value): bool => $value !== '')) continue;

            $sheetRows[] = ['row_number' => $rowNumber, 'values' => $values, 'formula_fields' => $formulaFields];
            if (!empty($values['google_map_link']) && (($values['latitude'] ?? '') === '' || ($values['longitude'] ?? '') === '')) $mapLinks[] = $values['google_map_link'];
        }

        // Resolve shortened Maps links together instead of making a blocking network request
        // for every row. Full Maps URLs with coordinates are parsed locally.
        $resolvedMapLinks = GoogleMapsLocationHelper::resolveCoordinatesBatch($mapLinks);
        $normalizedRows = [];
        foreach ($sheetRows as $sheetRow) {
            $mapLink = trim((string)($sheetRow['values']['google_map_link'] ?? ''));
            $sheetRow['data'] = self::normalizeRecord($sheetRow['values'], $resolvedMapLinks[$mapLink] ?? null, false);
            $normalizedRows[] = $sheetRow;
        }
        $existingDuplicates = self::findExistingDuplicateKeys($db, array_column($normalizedRows, 'data'));

        $seenInFile = [];
        $rows = [];
        foreach ($normalizedRows as $sheetRow) {
            $rowNumber = $sheetRow['row_number'];
            $formulaFields = $sheetRow['formula_fields'];
            $record = $sheetRow['data'];
            $errors = self::validateRecord($record, $formulaFields, $availableCategories);
            // Ownership is assigned to the importing admin when rows are saved.
            // Legacy owner columns are ignored so an owner is not required during import.
            $ownerError = '';

            if ($record['name'] !== '' && $record['city'] !== '' && $record['address'] !== '') {
                $duplicateKey = self::duplicateKey($record['name'], $record['city'], $record['address']);
                if (isset($seenInFile[$duplicateKey])) {
                    $errors[] = 'Duplicate Studio: this row repeats studio name, address, and city from row ' . $seenInFile[$duplicateKey] . '.';
                } else {
                    $seenInFile[$duplicateKey] = $rowNumber;
                }
                if (isset($existingDuplicates[$duplicateKey])) {
                    $errors[] = 'Duplicate Studio: a studio with this name, address, and city already exists.';
                }
            }

            $rows[] = [
                'row_number' => $rowNumber,
                'data' => $record,
                'owner_id' => null,
                'matched_owner_name' => '',
                'owner_error' => $ownerError,
                'can_create_owner' => false,
                'errors' => array_values(array_unique($errors)),
                'status' => self::status($errors, '')
            ];
        }
        $workbook->disconnectWorksheets();

        if (!$rows) throw new \InvalidArgumentException('No studio data rows were found on the Studios sheet.');
        return $rows;
    }

    public static function normalizeRecord(array $row, ?array $resolvedMapCoordinates = null, bool $resolveMapLink = true): array {
        $facilities = self::splitList((string)($row['facilities'] ?? ''));
        $amenities = self::splitList((string)($row['amenities'] ?? ''));
        $allFacilities = [];
        $seen = [];
        foreach (array_merge($facilities, $amenities) as $facility) {
            $key = strtolower($facility);
            if (!isset($seen[$key])) { $seen[$key] = true; $allFacilities[] = $facility; }
        }
        $equipment = self::splitList((string)($row['equipment'] ?? ''));
        $googleMapLink = trim((string)($row['google_map_link'] ?? ''));
        $latitude = trim((string)($row['latitude'] ?? ''));
        $longitude = trim((string)($row['longitude'] ?? ''));
        if ($googleMapLink !== '' && ($latitude === '' || $longitude === '')) {
            $mapCoordinates = $resolvedMapCoordinates;
            if ($mapCoordinates === null && $resolveMapLink) $mapCoordinates = self::coordinatesFromGoogleMapsUrl($googleMapLink);
            if ($mapCoordinates !== null) {
                $latitude = (string)$mapCoordinates['latitude'];
                $longitude = (string)$mapCoordinates['longitude'];
            }
        }
        return [
            'name' => trim((string)($row['studio_name'] ?? '')),
            'owner_name' => trim((string)($row['owner_name'] ?? '')),
            'owner_email' => strtolower(trim((string)($row['owner_email'] ?? ''))),
            'owner_password' => trim((string)($row['owner_password'] ?? '')),
            'email' => trim((string)($row['email'] ?? '')),
            'whatsapp' => trim((string)($row['whatsapp'] ?? '')),
            'phone' => trim((string)($row['phone'] ?? '')),
            'booking_phone' => trim((string)($row['whatsapp'] ?? '')) !== '' ? trim((string)$row['whatsapp']) : trim((string)($row['phone'] ?? '')),
            'address' => trim((string)($row['address'] ?? '')),
            'city' => trim((string)($row['city'] ?? '')),
            'state' => trim((string)($row['state'] ?? '')),
            'pincode' => trim((string)($row['pincode'] ?? '')),
            'category' => trim((string)($row['category'] ?? '')),
            'description' => trim((string)($row['description'] ?? '')),
            'facilities' => $allFacilities,
            'equipment_items' => $equipment,
            'equipment' => implode("\n", $equipment),
            'rent_per_hour' => trim((string)($row['rent_per_hour'] ?? '')),
            'opening_time' => trim((string)($row['opening_time'] ?? '')),
            'closing_time' => trim((string)($row['closing_time'] ?? '')),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'google_map_link' => $googleMapLink,
            'is_verified' => self::parseBoolean((string)($row['is_verified'] ?? '')),
            'is_approved' => 1,
            'facilities_source' => trim((string)($row['facilities'] ?? '')),
            'amenities_source' => trim((string)($row['amenities'] ?? '')),
            'boolean_verified_source' => trim((string)($row['is_verified'] ?? '')),
        ];
    }

    public static function validateRecord(array $data, array $formulaFields = [], ?array $availableCategories = null): array {
        $errors = [];
        if ($formulaFields) $errors[] = 'Formula cells are not allowed (' . implode(', ', $formulaFields) . '). Replace them with plain values.';
        foreach (['name' => 'studio_name', 'address' => 'address', 'city' => 'city', 'state' => 'state', 'category' => 'category', 'rent_per_hour' => 'rent_per_hour', 'opening_time' => 'opening_time', 'closing_time' => 'closing_time'] as $field => $label) {
            if ($data[$field] === '') $errors[] = "Missing Required Field: {$label}.";
        }
        $lengthLimits = [
            'name' => 150, 'owner_name' => 150, 'owner_email' => 254, 'email' => 150,
            'phone' => 40, 'whatsapp' => 40, 'address' => 255, 'city' => 120,
            'state' => 120, 'pincode' => 10, 'description' => 20000,
            'equipment' => 20000, 'google_map_link' => GoogleMapsLocationHelper::MAX_URL_LENGTH
        ];
        foreach ($lengthLimits as $field => $limit) {
            if (self::length((string)$data[$field]) > $limit) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " exceeds {$limit} characters.";
        }
        $importCategories = array_filter(array_map('trim', explode(',', (string)$data['category'])));
        if (!$importCategories || array_diff($importCategories, $availableCategories ?? StudioDetailsHelper::CATEGORIES)) {
            $errors[] = 'Invalid category. Use one or more current studio categories separated by commas.';
        } else {
            $data['category'] = implode(',', array_values(array_unique($importCategories)));
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid Email: studio contact email is not valid.';
        if ($data['booking_phone'] !== '' && WhatsAppHelper::normalizeNumber($data['booking_phone']) === null) $errors[] = 'Invalid WhatsApp/phone: enter 10–15 digits, optionally with a country code.';
        foreach (['phone', 'whatsapp'] as $phoneField) {
            if ($data[$phoneField] !== '' && WhatsAppHelper::normalizeNumber($data[$phoneField]) === null) {
                $errors[] = 'Invalid WhatsApp/phone in the ' . $phoneField . ' column.';
            }
        }
        if (!self::isPriceUndisclosed($data['rent_per_hour']) && $data['rent_per_hour'] !== '' && (!is_numeric($data['rent_per_hour']) || (float)$data['rent_per_hour'] <= 0)) $errors[] = 'rent_per_hour must be a number greater than zero, or use No / Not disclosed.';
        $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';
        foreach (['opening_time', 'closing_time'] as $field) {
            if ($data[$field] !== '' && !preg_match($timePattern, $data[$field])) $errors[] = "Invalid time: {$field} must use HH:MM (24-hour) format.";
        }
        if (preg_match($timePattern, $data['opening_time']) && preg_match($timePattern, $data['closing_time']) && $data['closing_time'] <= $data['opening_time']) {
            $errors[] = 'closing_time must be later than opening_time.';
        }
        if ($data['pincode'] !== '' && !preg_match('/^\d{6}$/', $data['pincode'])) $errors[] = 'Pincode must contain six digits.';
        $hasLatitude = $data['latitude'] !== '';
        $hasLongitude = $data['longitude'] !== '';
        if (!$hasLatitude || !$hasLongitude) $errors[] = 'Map pin could not be resolved. A Google Maps search link (/maps/search/?api=1&query=...) contains address text, not the exact pin. Paste a direct Google Maps pin/share link for the studio location. A saved pin is required for Near Me.';
        foreach (['latitude' => [-90, 90], 'longitude' => [-180, 180]] as $field => [$min, $max]) {
            if ($data[$field] !== '' && (!is_numeric($data[$field]) || !is_finite((float)$data[$field]) || (float)$data[$field] < $min || (float)$data[$field] > $max)) {
                $errors[] = "{$field} must be a valid coordinate between {$min} and {$max}.";
            }
        }
        if ($data['google_map_link'] === '') {
            $errors[] = 'google_map_link is required. Paste the studio pin URL from Google Maps.';
        } elseif (!self::isGoogleMapsUrl($data['google_map_link'])) {
            $errors[] = 'google_map_link must be a supported Google Maps, Apple Maps, Bing Maps or OpenStreetMap link.';
        }
        foreach ([
            'is_verified' => $data['boolean_verified_source']
        ] as $field => $source) {
            if ($source !== '' && !in_array(strtolower($source), ['yes', 'no', '1', '0'], true)) $errors[] = "{$field} must be Yes, No, 1, or 0.";
        }
        if (count($data['facilities']) > 40) $errors[] = 'Use no more than 40 combined facilities and amenities per studio.';
        foreach ($data['facilities'] as $facility) if (self::length($facility) > 100) $errors[] = 'Facility and amenity names must be 100 characters or fewer.';
        if (count($data['equipment_items']) > 100) $errors[] = 'Use no more than 100 equipment items per studio.';
        foreach ($data['equipment_items'] as $item) if (self::length($item) > 200) $errors[] = 'Equipment item names must be 200 characters or fewer.';
        return array_values(array_unique($errors));
    }

    public static function isDuplicate(PDO $db, string $name, string $city, string $address): bool {
        $stmt = $db->prepare("SELECT id FROM studios WHERE LOWER(TRIM(name)) = LOWER(:name) AND LOWER(TRIM(city)) = LOWER(:city) AND LOWER(TRIM(address)) = LOWER(:address) AND deleted_at IS NULL LIMIT 1");
        $stmt->execute(['name' => trim($name), 'city' => trim($city), 'address' => trim($address)]);
        return (bool)$stmt->fetchColumn();
    }

    /** @return array<string, bool> */
    private static function findExistingDuplicateKeys(PDO $db, array $records): array {
        $unique = [];
        foreach ($records as $record) {
            if (!is_array($record) || $record['name'] === '' || $record['city'] === '' || $record['address'] === '') continue;
            $key = self::duplicateKey($record['name'], $record['city'], $record['address']);
            $unique[$key] = [$record['name'], $record['city'], $record['address']];
        }
        if (!$unique) return [];

        $conditions = [];
        $params = [];
        $index = 0;
        foreach ($unique as [$name, $city, $address]) {
            $nameParam = 'duplicate_name_' . $index;
            $cityParam = 'duplicate_city_' . $index;
            $addressParam = 'duplicate_address_' . $index;
            $conditions[] = '(LOWER(TRIM(name)) = LOWER(:' . $nameParam . ') AND LOWER(TRIM(city)) = LOWER(:' . $cityParam . ') AND LOWER(TRIM(address)) = LOWER(:' . $addressParam . '))';
            $params[$nameParam] = trim($name);
            $params[$cityParam] = trim($city);
            $params[$addressParam] = trim($address);
            $index++;
        }

        $sql = 'SELECT name, city, address FROM studios WHERE deleted_at IS NULL AND (' . implode(' OR ', $conditions) . ')';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $existing = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $existing[self::duplicateKey((string)$row['name'], (string)$row['city'], (string)$row['address'])] = true;
        }
        return $existing;
    }

    private static function isGoogleMapsUrl(string $value): bool {
        return GoogleMapsLocationHelper::isGoogleMapsUrl($value);
    }

    private static function coordinatesFromGoogleMapsUrl(string $value): ?array {
        return GoogleMapsLocationHelper::resolveCoordinates($value);
    }

    public static function duplicateKey(string $name, string $city, string $address): string {
        return hash('sha256', implode("\0", array_map(static fn(string $value): string => strtolower(trim($value)), [$name, $city, $address])));
    }

    public static function status(array $errors, string $ownerError): string {
        if ($errors) {
            foreach ($errors as $error) {
                if (str_starts_with($error, 'Duplicate Studio')) return 'Duplicate Studio';
                if (str_starts_with($error, 'Missing Required Field')) return 'Missing Required Field';
                if (str_starts_with($error, 'Invalid Email')) return 'Invalid Email';
            }
            if (str_contains(implode(' ', $errors), 'Owner email format')) return 'Invalid Owner Email';
            return 'Invalid Data';
        }
        if ($ownerError !== '') {
            return str_contains($ownerError, 'invalid') ? 'Invalid Owner Email' : 'Owner Not Found';
        }
        return 'Valid';
    }

    public static function splitList(string $value): array {
        $items = preg_split('/[,;\r\n]+/', $value) ?: [];
        $unique = [];
        $seen = [];
        foreach ($items as $item) {
            $item = trim($item);
            $key = strtolower($item);
            if ($item !== '' && !isset($seen[$key])) { $seen[$key] = true; $unique[] = $item; }
        }
        return $unique;
    }

    public static function parseBoolean(string $value): int {
        return in_array(strtolower(trim($value)), ['yes', '1'], true) ? 1 : 0;
    }

    public static function isPriceUndisclosed(string $price): bool {
        return in_array(strtolower(trim($price)), ['no', 'not disclosed', 'not disclosed yet', 'undisclosed', 'n/a', 'na', 'price on request'], true);
    }

    private static function length(string $value): int {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
