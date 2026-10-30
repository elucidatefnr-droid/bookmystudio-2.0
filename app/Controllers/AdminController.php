<?php
/**
 * StudioHub Admin Panel Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\CSRF;
use App\Core\ActivityLog;
use App\Core\CookieVisitAnalytics;
use App\Models\User;
use App\Models\Studio;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Cms;
use App\Models\BlogPost;
use App\Models\Notification;
use App\Helpers\ExportHelper;
use App\Helpers\MailerHelper;
use App\Helpers\LocalUploadHelper;
use App\Helpers\WhatsAppHelper;
use App\Helpers\StudioDetailsHelper;
use App\Helpers\StudioImportHelper;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminController extends Controller {

    public function __construct() {
        Auth::requireRole('admin', '/login');
    }

    public function dashboard(): void {
        $bookingModel = new Booking();
        $stats = $bookingModel->getAdminStats();

        $db = \App\Core\Database::getInstance();

        $studioBookingStats = $db->query("SELECT s.id, s.name, COUNT(b.id) AS booking_count, COALESCE(SUM(CASE WHEN b.payment_status='paid' THEN b.final_amount ELSE 0 END),0) AS revenue FROM studios s LEFT JOIN bookings b ON b.studio_id=s.id WHERE s.deleted_at IS NULL GROUP BY s.id ORDER BY booking_count DESC, s.name")->fetchAll();
        $studioBookingGroups = [];
        foreach ($studioBookingStats as $studioStat) {
            $studioBookingGroups[(int)$studioStat['id']] = $studioStat;
        }
        $selectedStudioId = filter_var($_GET['studio_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $selectedStudioId = $selectedStudioId !== false && isset($studioBookingGroups[$selectedStudioId]) ? (int)$selectedStudioId : 0;
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $page === false ? 1 : (int)$page;
        $perPage = 10;
        $selectedStudio = $studioBookingGroups[$selectedStudioId] ?? null;
        $selectedStudioBookings = [];
        $totalBookingPages = 1;
        if ($selectedStudio) {
            $totalBookingPages = max(1, (int)ceil((int)$selectedStudio['booking_count'] / $perPage));
            $page = min($page, $totalBookingPages);
            $offset = ($page - 1) * $perPage;
            $selectedStudioBookings = $bookingModel->query(
                'SELECT * FROM bookings WHERE studio_id = :studio_id ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
                ['studio_id' => $selectedStudioId]
            );
        }
        $recentActivity = ActivityLog::search(['q' => '', 'role' => '', 'method' => '', 'status' => ''], 8, 0)['rows'];
        $cookieVisitStats = CookieVisitAnalytics::summary();

        $this->view('admin/dashboard', [
            'pageTitle' => 'Admin Control Panel',
            'stats' => $stats,
            'studioBookingGroups' => $studioBookingGroups,
            'selectedStudioId' => $selectedStudioId,
            'selectedStudio' => $selectedStudio,
            'selectedStudioBookings' => $selectedStudioBookings,
            'bookingPage' => $page,
            'totalBookingPages' => $totalBookingPages,
            'recentActivity' => $recentActivity,
            'cookieVisitStats' => $cookieVisitStats
        ], 'layouts/admin-sidebar');
    }

    public function support(): void {
        $this->view('dashboard/support', [
            'pageTitle' => 'Help & Support',
            'supportRole' => 'admin',
            'supportHome' => APP_URL . '/admin/dashboard',
            'supportLinks' => [
                ['label' => 'All studios', 'description' => 'Review listings, owners, and photo status.', 'url' => APP_URL . '/admin/studios', 'icon' => 'bi-buildings'],
                ['label' => 'Import studios', 'description' => 'Import listings and manage studio photos.', 'url' => APP_URL . '/admin/studios/import', 'icon' => 'bi-file-earmark-spreadsheet'],
                ['label' => 'Bookings', 'description' => 'Review reservations across the platform.', 'url' => APP_URL . '/admin/bookings', 'icon' => 'bi-receipt'],
            ],
            'supportFaqs' => [
                ['question' => 'Where can I review or update a studio listing?', 'answer' => 'Open All Studios to find a listing, review its status, edit its details, or manage its owner.'],
                ['question' => 'How do I import studio records and photos?', 'answer' => 'Use Import Studios in the dashboard menu. The page includes the workbook template, photo upload guidance, and a photo preview.'],
                ['question' => 'Where can I review reservations?', 'answer' => 'Open Bookings to search and manage reservations. The dashboard overview also lets you select a studio and page through its bookings.'],
            ],
        ], 'layouts/admin-sidebar');
    }

    public function activityLogs(): void {
        $role = trim((string)($_GET['role'] ?? ''));
        $method = strtoupper(trim((string)($_GET['method'] ?? '')));
        $status = trim((string)($_GET['status'] ?? ''));
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
            'role' => in_array($role, ['guest', 'user', 'owner', 'admin'], true) ? $role : '',
            'method' => in_array($method, ['GET', 'POST'], true) ? $method : '',
            'status' => in_array($status, ['successful', 'failed'], true) ? $status : '',
        ];
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false ? 1 : max(1, min(1000000, (int)$page));
        $perPage = 50;
        $result = ActivityLog::search($filters, $perPage, ($page - 1) * $perPage);

        $this->view('admin/activity-logs', [
            'pageTitle' => 'Activity Logs',
            'filters' => $filters,
            'logs' => $result['rows'],
            'totalLogs' => $result['total'],
            'summary' => ActivityLog::summary(),
            'currentPage' => $page,
            'perPage' => $perPage,
        ], 'layouts/admin-sidebar');
    }

    public function users(): void {
        $userModel = new User();
        $users = $userModel->getAllUsers();

        $this->view('admin/users', [
            'pageTitle' => 'User Management',
            'users' => $users
        ], 'layouts/admin-sidebar');
    }

    public function toggleUserStatus(string $id): void {
        $userId = (int)$id;
        $userModel = new User();
        $user = $userModel->find($userId);

        if ($user && $user['role'] !== 'admin') {
            $newStatus = ($user['status'] === 'active') ? 'suspended' : 'active';
            $userModel->update($userId, ['status' => $newStatus]);
            Session::setFlash('success', "User '{$user['name']}' status set to {$newStatus}.");
        }
        $this->redirect('/admin/users');
    }

    public function owners(): void {
        $userModel = new User();
        $owners = $userModel->getAllOwners();

        $this->view('admin/owners', [
            'pageTitle' => 'Studio Owner Management',
            'owners' => $owners
        ], 'layouts/admin-sidebar');
    }

    public function updateOwnerStatus(string $id): void {
        $ownerId = (int)$id;
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['active', 'suspended'], true) || !CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid owner account action. Please try again.');
            $this->redirect('/admin/owners');
        }

        $userModel = new User();
        $owner = $userModel->find($ownerId);

        if ($owner && $owner['role'] === 'owner') {
            $updates = ['status' => $status];
            $userModel->update($ownerId, $updates);
            MailerHelper::send($owner['email'], $owner['name'], "Owner Account Status Update", "<p>Hi {$owner['name']}, your Studio Owner account status is now <strong>{$status}</strong>.</p>");
            Session::setFlash('success', $status === 'active' ? 'Owner account reactivated.' : 'Owner account suspended.');
        }
        $this->redirect('/admin/owners');
    }

    public function studios(): void {
        $db = \App\Core\Database::getInstance();
        $sql = "SELECT s.*, u.name as owner_name, u.email as owner_email, (SELECT COUNT(*) FROM bookings b WHERE b.studio_id=s.id) as booking_count, (SELECT COALESCE(SUM(b.final_amount),0) FROM bookings b WHERE b.studio_id=s.id AND b.payment_status='paid') as booking_revenue FROM studios s JOIN users u ON s.owner_id = u.id ORDER BY s.id DESC";
        $studios = $db->query($sql)->fetchAll();
        $owners = $this->getActiveStudioOwners();

        $this->view('admin/studios', [
            'pageTitle' => 'Studio Management',
            'studios' => $studios,
            'studioOwners' => $owners
        ], 'layouts/admin-sidebar');
    }

    public function studioCategories(): void {
        $categoryModel = new \App\Models\StudioCategory();
        $categories = $categoryModel->all('name ASC');
        foreach ($categories as &$category) $category['usage_count'] = $categoryModel->usageCount((int)$category['id']);
        unset($category);
        $this->view('admin/studio-categories', ['pageTitle' => 'Studio Categories', 'categories' => $categories], 'layouts/admin-sidebar');
    }

    public function saveStudioCategory(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) { Session::setFlash('error', 'Invalid security token.'); $this->redirect('/admin/studio-categories'); }
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) { Session::setFlash('error', 'Category name is required and must be 120 characters or fewer.'); $this->redirect('/admin/studio-categories'); }
        try {
            (new \App\Models\StudioCategory())->create(['name' => $name]);
            Session::setFlash('success', 'Studio category added.');
        } catch (\PDOException $error) { Session::setFlash('error', 'That category already exists.'); }
        $this->redirect('/admin/studio-categories');
    }

    public function renameStudioCategory(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) { Session::setFlash('error', 'Invalid security token.'); $this->redirect('/admin/studio-categories'); }
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) { Session::setFlash('error', 'Category name is required and must be 120 characters or fewer.'); $this->redirect('/admin/studio-categories'); }
        try {
            if (!(new \App\Models\StudioCategory())->rename((int)$id, $name)) { Session::setFlash('error', 'Category not found.'); }
            else { Session::setFlash('success', 'Category renamed. Existing studio listings were updated too.'); }
        } catch (\PDOException $error) { Session::setFlash('error', 'That category name already exists.'); }
        $this->redirect('/admin/studio-categories');
    }

    public function deleteStudioCategory(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) { Session::setFlash('error', 'Invalid security token.'); $this->redirect('/admin/studio-categories'); }
        $categoryModel = new \App\Models\StudioCategory();
        $categoryId = (int)$id;
        if (!$categoryModel->find($categoryId)) Session::setFlash('error', 'Category not found.');
        elseif ($categoryModel->usageCount($categoryId) > 0) Session::setFlash('error', 'This category is assigned to studio listings. Rename it or remove it from those listings before deleting.');
        else { $categoryModel->delete($categoryId); Session::setFlash('success', 'Studio category deleted.'); }
        $this->redirect('/admin/studio-categories');
    }

    public function importStudios(): void {
        $preview = Session::get('admin_studio_import_preview');
        if (!is_array($preview) || (int)($preview['created_at'] ?? 0) < time() - 1800) {
            Session::remove('admin_studio_import_preview');
            $preview = null;
        }
        $this->renderStudioImport([
            'previewRows' => $preview['rows'] ?? null,
            'importToken' => $preview['token'] ?? '',
            'result' => Session::get('admin_studio_import_result')
        ]);
        Session::remove('admin_studio_import_result');
    }

    public function downloadStudioImportTemplate(): void {
        $db = \App\Core\Database::getInstance();
        $categories = $facilities = $equipment = [];
        try { $categories = $db->query('SELECT name FROM studio_categories ORDER BY name')->fetchAll(\PDO::FETCH_COLUMN); } catch (\PDOException $error) { /* Use built-in options until the categories migration is applied. */ }
        try { $facilities = $db->query('SELECT name FROM facilities ORDER BY name')->fetchAll(\PDO::FETCH_COLUMN); } catch (\PDOException $error) { /* Use built-in options if the facilities table is unavailable. */ }
        try {
            foreach ($db->query('SELECT equipment FROM studios WHERE equipment IS NOT NULL AND equipment <> ""')->fetchAll(\PDO::FETCH_COLUMN) as $stored) {
                $items = json_decode((string)$stored, true);
                if (is_array($items)) {
                    foreach ($items as $item) $equipment[] = is_array($item) ? (string)($item['name'] ?? '') : (string)$item;
                } else {
                    $equipment = array_merge($equipment, preg_split('/[,\\r\\n]+/', (string)$stored, -1, PREG_SPLIT_NO_EMPTY) ?: []);
                }
            }
        } catch (\PDOException $error) { /* The template includes common equipment suggestions. */ }
        $book = StudioImportHelper::createTemplate($categories, $facilities, $equipment);
        $writer = new Xlsx($book);
        $filename = 'BookMyStudio_Studio_Import_Template.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        $writer->save('php://output');
        $book->disconnectWorksheets();
        exit;
    }

    public function previewStudioImport(): void {
        $file = $_FILES['studio_file'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::setFlash('error', 'Choose an Excel workbook to preview.');
            $this->redirect('/admin/studios/import');
        }
        if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > StudioImportHelper::MAX_FILE_SIZE) {
            Session::setFlash('error', 'Excel files must be smaller than 5 MB.');
            $this->redirect('/admin/studios/import');
        }
        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls'], true) || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
            Session::setFlash('error', 'Upload a valid .xlsx or .xls Excel workbook.');
            $this->redirect('/admin/studios/import');
        }
        if ($extension === 'xlsx' && !class_exists(\ZipArchive::class)) {
            Session::setFlash('error', 'This server cannot read .xlsx files because the PHP zip extension is disabled. Enable extension=zip in php.ini, then restart the PHP server.');
            $this->redirect('/admin/studios/import');
        }

        try {
            if (!\App\Helpers\RateLimiter::checkAtomic('map_import_' . Auth::id(), 5, 60)) {
                Session::setFlash('error', 'Please wait a minute before previewing another workbook.');
                $this->redirect('/admin/studios/import');
            }
            $rows = StudioImportHelper::parseAndValidate((string)$file['tmp_name'], \App\Core\Database::getInstance(), (new \App\Models\StudioCategory())->getNames());
            $preview = ['token' => bin2hex(random_bytes(24)), 'created_at' => time(), 'rows' => $rows];
            Session::set('admin_studio_import_preview', $preview);
            $this->renderStudioImport([
                'previewRows' => $rows,
                'importToken' => $preview['token'],
                'result' => null
            ]);
        } catch (\InvalidArgumentException $error) {
            Session::setFlash('error', $error->getMessage());
            $this->redirect('/admin/studios/import');
        } catch (\Throwable $error) {
            // Keep the parser's underlying cause in the server log so import
            // failures can be diagnosed without exposing server details in UI.
            error_log('[StudioImport] Preview failed (' . get_class($error) . ', code ' . (string)$error->getCode() . '): ' . $error->getMessage());
            Session::setFlash('error', 'The workbook could not be read. Check that it is a valid Excel file and uses the sample template headings.');
            $this->redirect('/admin/studios/import');
        }
    }

    public function processStudioImport(): void {
        $preview = Session::get('admin_studio_import_preview');
        $postedToken = is_string($_POST['import_token'] ?? null) ? $_POST['import_token'] : '';
        if (!is_array($preview) || (int)($preview['created_at'] ?? 0) < time() - 1800
            || !is_string($preview['token'] ?? null) || $postedToken === ''
            || !hash_equals($preview['token'], $postedToken) || !is_array($preview['rows'] ?? null)) {
            Session::remove('admin_studio_import_preview');
            Session::setFlash('error', 'This import preview expired. Upload the workbook again.');
            $this->redirect('/admin/studios/import');
        }

        $db = \App\Core\Database::getInstance();
        $adminQuery = $db->prepare("SELECT id, name, email, phone FROM users WHERE id = :id AND role = 'admin' LIMIT 1");
        $adminQuery->execute(['id' => Auth::id()]);
        $adminOwner = $adminQuery->fetch();
        if (!$adminOwner) {
            Session::setFlash('error', 'Could not identify the admin account for studio ownership.');
            $this->redirect('/admin/studios/import');
        }
        $studios = new Studio();
        $facilityCache = [];
        foreach ($db->query('SELECT id, name FROM facilities')->fetchAll() as $facility) {
            $facilityCache[$this->facilityKey((string)$facility['name'])] = (int)$facility['id'];
        }

        $resultRows = [];
        $importCategories = (new \App\Models\StudioCategory())->getNames();
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        foreach ($preview['rows'] as $row) {
            $rowNumber = (int)$row['row_number'];
            $rowData = $row['data'];
            $owner = $adminOwner;
            // Recheck previews created before validation rules changed.
            $row['errors'] = array_values(array_unique(array_merge($row['errors'], StudioImportHelper::validateRecord($rowData, [], $importCategories))));

            if ($row['errors']) {
                $skipped++;
                $resultRows[] = $this->studioImportResultRow($row, 'Skipped', $row['errors']);
                continue;
            }
            if (StudioImportHelper::isDuplicate($db, $rowData['name'], $rowData['city'], $rowData['address'])) {
                $skipped++;
                $resultRows[] = $this->studioImportResultRow($row, 'Skipped', ['Duplicate Studio: a studio with this name, address, and city already exists.']);
                continue;
            }

            $addedFacilityKeys = [];
            try {
                $db->beginTransaction();
                if (StudioImportHelper::isDuplicate($db, $rowData['name'], $rowData['city'], $rowData['address'])) {
                    $db->rollBack();
                    $skipped++;
                    $resultRows[] = $this->studioImportResultRow($row, 'Skipped', ['Duplicate Studio: another matching studio was added before this row was imported.']);
                    continue;
                }

                $studioId = $studios->create([
                    'owner_id' => (int)$owner['id'],
                    'name' => $rowData['name'],
                    'description' => $rowData['description'],
                    'equipment' => $rowData['equipment'],
                    'category' => $rowData['category'],
                    'address' => $rowData['address'],
                    'city' => $rowData['city'],
                    'state' => $rowData['state'],
                    'pincode' => $rowData['pincode'],
                    'phone' => $rowData['booking_phone'] !== '' ? $rowData['booking_phone'] : (string)($owner['phone'] ?? ''),
                    'email' => $rowData['email'] !== '' ? $rowData['email'] : (string)$owner['email'],
                    // Zero is the database-compatible marker for an undisclosed rate.
                    'hourly_rate' => StudioImportHelper::isPriceUndisclosed((string)$rowData['rent_per_hour']) ? 0 : (float)$rowData['rent_per_hour'],
                    'opening_time' => $rowData['opening_time'] . ':00',
                    'closing_time' => $rowData['closing_time'] . ':00',
                    'latitude' => $rowData['latitude'] === '' ? null : (float)$rowData['latitude'],
                    'longitude' => $rowData['longitude'] === '' ? null : (float)$rowData['longitude'],
                    'google_map_link' => $rowData['google_map_link'] === '' ? null : $rowData['google_map_link'],
                    'is_verified' => (int)$rowData['is_verified'],
                    'is_approved' => 1,
                    'status' => 'active'
                ]);

                $facilityIds = [];
                foreach ($rowData['facilities'] as $facilityName) {
                    $facilityKey = $this->facilityKey($facilityName);
                    if ($facilityKey === '') continue;
                    if (!isset($facilityCache[$facilityKey])) {
                        $find = $db->prepare('SELECT id FROM facilities WHERE LOWER(name) = LOWER(:name) LIMIT 1');
                        $find->execute(['name' => $facilityName]);
                        $facilityId = (int)$find->fetchColumn();
                        if (!$facilityId) {
                            $asciiName = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $facilityName);
                            $codeBase = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $asciiName === false ? $facilityName : $asciiName), '_'));
                            $code = substr($codeBase !== '' ? $codeBase : 'facility', 0, 35) . '_' . substr(hash('sha256', $facilityKey), 0, 8);
                            $insert = $db->prepare('INSERT IGNORE INTO facilities (name, code, icon) VALUES (:name, :code, :icon)');
                            $insert->execute(['name' => $facilityName, 'code' => $code, 'icon' => 'bi-check-circle']);
                            $find->execute(['name' => $facilityName]);
                            $facilityId = (int)$find->fetchColumn();
                        }
                        if (!$facilityId) throw new \RuntimeException('Facility could not be added.');
                        $facilityCache[$facilityKey] = $facilityId;
                        $addedFacilityKeys[] = $facilityKey;
                    }
                    $facilityIds[] = $facilityCache[$facilityKey];
                }
                $studios->syncFacilities($studioId, array_values(array_unique($facilityIds)));
                // Intentionally do not insert studio_images rows here. Owners upload photos later.
                $db->commit();
                $imported++;
                $resultRows[] = $this->studioImportResultRow($row, 'Imported', [], (int)$studioId, (string)$owner['name'], (string)$owner['email']);
            } catch (\Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                foreach ($addedFacilityKeys as $key) unset($facilityCache[$key]);
                error_log('[StudioImport] Row ' . $rowNumber . ' failed (' . get_class($error) . ', code ' . (string)$error->getCode() . ').');
                $failed++;
                $resultRows[] = $this->studioImportResultRow($row, 'Failed', ['The database could not save this row. Check the location metadata migration and the listed values.']);
            }
        }

        Session::remove('admin_studio_import_preview');
        Session::set('admin_studio_import_result', [
                'total_rows' => count($preview['rows']),
                'imported' => $imported,
                'skipped' => $skipped,
                'failed' => $failed,
                'rows' => $resultRows
        ]);
        $this->redirect('/admin/studios/import');
    }

    public function processStudioImageImport(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token. Please try uploading the photos again.');
            $this->redirect('/admin/studios/import');
        }
        $checked = LocalUploadHelper::validateUploads($_FILES['images'] ?? [], 50);
        if ($checked['errors']) {
            Session::setFlash('error', implode(' ', array_map(static fn(string $message): string => htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), array_slice($checked['errors'], 0, 4))));
            $this->redirect('/admin/studios/import');
        }
        if (!$checked['files']) {
            Session::setFlash('error', 'Choose photos named with the studio mobile number or Studio ID, such as 9876543210.jpg or 42_01.jpg.');
            $this->redirect('/admin/studios/import');
        }

        $db = \App\Core\Database::getInstance();
        $phoneStudios = [];
        $existingStudioIds = [];
        foreach ($db->query('SELECT id, phone FROM studios WHERE deleted_at IS NULL')->fetchAll(\PDO::FETCH_ASSOC) as $studioContact) {
            $existingStudioIds[(int)$studioContact['id']] = true;
            $normalizedPhone = WhatsAppHelper::normalizeNumber((string)($studioContact['phone'] ?? ''));
            if ($normalizedPhone !== null) $phoneStudios[$normalizedPhone][] = (int)$studioContact['id'];
        }
        $existingSequencesByStudio = [];
        $uploadsDirectory = dirname(__DIR__, 2) . '/public/uploads/';
        $incomingSizes = [];
        foreach ($checked['files'] as $file) $incomingSizes[(int)$file['size']] = true;
        $existingImageHashes = [];
        foreach ($db->query('SELECT studio_id, image_url FROM studio_images')->fetchAll(\PDO::FETCH_ASSOC) as $existingImage) {
            $existingStudioId = (int)$existingImage['studio_id'];
            $storedFileName = basename((string)parse_url((string)$existingImage['image_url'], PHP_URL_PATH));
            if (preg_match('/^studio_' . $existingStudioId . '_(\d{2})_/i', $storedFileName, $storedSequence)) {
                $existingSequencesByStudio[$existingStudioId][(int)$storedSequence[1]] = true;
            }
            $storedPath = $uploadsDirectory . $storedFileName;
            $storedSize = is_file($storedPath) ? filesize($storedPath) : false;
            if ($storedSize !== false && isset($incomingSizes[(int)$storedSize])) {
                $storedHash = hash_file('sha256', $storedPath);
                if (is_string($storedHash)) $existingImageHashes[$storedHash] = true;
            }
        }
        $images = [];
        $byStudio = [];
        $seenFileNames = [];
        $seenUploadHashes = [];
        $skippedFiles = [];
        $skipFile = static function (string $fileName, string $reason) use (&$skippedFiles): void {
            $skippedFiles[] = htmlspecialchars($fileName, ENT_QUOTES, 'UTF-8') . ': ' . $reason;
        };
        foreach ($checked['files'] as $file) {
            $baseName = basename((string)$file['name']);
            $fileNameKey = strtolower($baseName);
            if (isset($seenFileNames[$fileNameKey])) {
                $skipFile($baseName, 'duplicate filename in this upload; only the first copy was kept.');
                continue;
            }
            $seenFileNames[$fileNameKey] = true;
            $fileHash = hash_file('sha256', (string)$file['tmp_name']);
            if (!is_string($fileHash)) {
                $skipFile($baseName, 'the image could not be checked for duplicates.');
                continue;
            }
            if (isset($existingImageHashes[$fileHash]) || isset($seenUploadHashes[$fileHash])) {
                $skipFile($baseName, 'duplicate image content; this copy was skipped.');
                continue;
            }
            $phoneMatch = [];
            $idMatch = [];
            $studioId = 0;
            $suffix = '';
            if (preg_match('/^(\d{10,15})(?:[_\-\s]+(.+?))?\.(?:jpe?g|png|webp)$/i', $baseName, $phoneMatch)) {
                $phoneKey = WhatsAppHelper::normalizeNumber((string)$phoneMatch[1]);
                $matchedStudios = $phoneKey !== null ? ($phoneStudios[$phoneKey] ?? []) : [];
                if (count($matchedStudios) > 1) {
                    $skipFile($baseName, 'mobile number matches multiple studios; use the Studio ID format.');
                    continue;
                }
                if (!$matchedStudios) {
                    $skipFile($baseName, 'no studio matches that mobile number.');
                    continue;
                }
                $studioId = (int)$matchedStudios[0];
                $suffix = trim((string)($phoneMatch[2] ?? ''));
            } elseif (preg_match('/^(\d+)(?:[_\-\s]+(.+?))?\.(?:jpe?g|png|webp)$/i', $baseName, $idMatch)) {
                $studioId = (int)$idMatch[1];
                $suffix = trim((string)($idMatch[2] ?? ''));
            } else {
                $skipFile($baseName, 'filename must start with a studio mobile number or Studio ID.');
                continue;
            }
            $requestedSequence = null;
            if ($suffix !== '' && preg_match('/^\(?0*(\d{1,2})\)?$/', $suffix, $sequenceMatch)) {
                $requestedSequence = (int)$sequenceMatch[1];
            }
            if ($studioId < 1 || ($requestedSequence !== null && ($requestedSequence < 1 || $requestedSequence > MAX_STUDIO_IMAGES))) {
                $skipFile($baseName, 'use a valid studio ID and an optional photo number from 01 to ' . MAX_STUDIO_IMAGES . '.');
                continue;
            }
            if (!isset($existingStudioIds[$studioId])) {
                $skipFile($baseName, "studio ID {$studioId} was not found.");
                continue;
            }
            // A filename maps to one stable photo slot. Skip it on later uploads
            // instead of inserting another database row for the same photo name.
            $sequence = $requestedSequence ?? 1;
            if (isset($existingSequencesByStudio[$studioId][$sequence])) {
                $skipFile($baseName, 'this photo name/number has already been uploaded for studio ' . $studioId . '.');
                continue;
            }
            if (isset($byStudio[$studioId][$sequence])) {
                $skipFile($baseName, 'this photo number is repeated in the current upload for studio ' . $studioId . '.');
                continue;
            }
            if ($sequence > MAX_STUDIO_IMAGES) {
                $skipFile($baseName, 'studio ' . $studioId . ' is already at the ' . MAX_STUDIO_IMAGES . '-photo limit.');
                continue;
            }
            $file['studio_id'] = $studioId;
            $file['sequence'] = $sequence;
            $images[] = $file;
            $byStudio[$studioId][$sequence] = true;
            $seenUploadHashes[$fileHash] = true;
        }

        foreach ($byStudio as $studioId => $sequences) {
            $countQuery = $db->prepare('SELECT COUNT(*) FROM studio_images WHERE studio_id = :id');
            $countQuery->execute(['id' => $studioId]);
            $availableSlots = max(0, MAX_STUDIO_IMAGES - (int)$countQuery->fetchColumn());
            $studioImages = array_values(array_filter($images, static fn(array $image): bool => (int)$image['studio_id'] === (int)$studioId));
            usort($studioImages, static fn(array $a, array $b): int => $a['sequence'] <=> $b['sequence']);
            foreach (array_slice($studioImages, $availableSlots) as $image) {
                $skipFile(basename((string)$image['name']), 'studio ' . $studioId . ' is already at the ' . MAX_STUDIO_IMAGES . '-photo limit.');
            }
            $images = array_values(array_filter($images, static fn(array $image): bool => (int)$image['studio_id'] !== (int)$studioId));
            $images = array_merge($images, array_slice($studioImages, 0, $availableSlots));
        }
        if (!$images) {
            $details = implode(' ', array_slice($skippedFiles, 0, 4));
            $onlySkipped = $skippedFiles && count(array_filter($skippedFiles, static fn(string $message): bool => str_contains($message, 'already been uploaded') || str_contains($message, 'duplicate filename') || str_contains($message, 'duplicate image content') || str_contains($message, 'photo number is repeated'))) === count($skippedFiles);
            Session::setFlash($onlySkipped ? 'success' : 'error', $onlySkipped
                ? 'No new photos uploaded. The already-uploaded or duplicate files were skipped. ' . $details
                : 'No photos matched a studio. Use filenames such as 9876543210.jpg or 42_01.jpg. ' . $details);
            $this->redirect('/admin/studios/import');
        }

        usort($images, static fn(array $a, array $b): int => [$a['studio_id'], $a['sequence']] <=> [$b['studio_id'], $b['sequence']]);
        $savedFiles = [];
        $studioModel = new Studio();
        $imagesByStudio = [];
        try {
            foreach ($images as $image) {
                $saved = LocalUploadHelper::uploadImage($image, (int)$image['studio_id'], (int)$image['sequence']);
                if (empty($saved['success'])) throw new \RuntimeException((string)($saved['message'] ?? 'An image could not be saved.'));
                $savedFiles[] = dirname(__DIR__, 2) . '/public/uploads/' . basename((string)parse_url($saved['url'], PHP_URL_PATH));
                $imagesByStudio[(int)$image['studio_id']][] = ['url' => $saved['url']];
            }

            $db->beginTransaction();
            foreach ($imagesByStudio as $studioId => $studioImages) $studioModel->saveImages((int)$studioId, $studioImages);
            $db->commit();
            $photoCount = count($images);
            $studioCount = count($imagesByStudio);
            $summary = "Saved {$photoCount} photo(s) for {$studioCount} studio(s). Images are stored on this host and sorted by studio ID and photo number.";
            if ($skippedFiles) $summary .= ' Skipped ' . count($skippedFiles) . ' file(s); the other valid photos were saved. ' . implode(' ', array_slice($skippedFiles, 0, 4)) . (count($skippedFiles) > 4 ? ' Additional skipped files are omitted from this message.' : '');
            Session::setFlash('success', $summary);
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            foreach ($savedFiles as $savedFile) if (is_file($savedFile)) @unlink($savedFile);
            error_log('[StudioImport] Bulk studio photo upload failed (' . get_class($error) . ', code ' . (string)$error->getCode() . ').');
            Session::setFlash('error', 'The photos could not be saved. Please check the upload folder permissions and try again.');
        }
        $this->redirect('/admin/studios/import');
    }

    public function deleteStudioPhotos(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token. Please reload the photo preview and try again.');
            $this->redirect('/admin/studios/import');
        }

        $deleteMode = (string)($_POST['delete_mode'] ?? '');
        $db = \App\Core\Database::getInstance();
        $imageIds = [];
        if ($deleteMode === 'selected') {
            $postedSelection = $_POST['selected_image_ids'] ?? ($_POST['image_ids'] ?? []);
            if (is_string($postedSelection)) {
                $postedIds = $postedSelection === '' ? [] : explode(',', $postedSelection);
            } elseif (is_array($postedSelection)) {
                $postedIds = $postedSelection;
            } else {
                Session::setFlash('error', 'Select one or more photos first.');
                $this->redirect('/admin/studios/import');
            }
            foreach ($postedIds as $postedId) {
                $imageId = is_scalar($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
                if ($imageId === false) {
                    Session::setFlash('error', 'The photo selection is invalid.');
                    $this->redirect('/admin/studios/import');
                }
                $imageIds[] = (int)$imageId;
            }
            $imageIds = array_values(array_unique($imageIds));
            if (!$imageIds) {
                Session::setFlash('error', 'Select one or more photos first.');
                $this->redirect('/admin/studios/import');
            }

            $placeholders = implode(',', array_fill(0, count($imageIds), '?'));
            $imagesQuery = $db->prepare("SELECT images.id, images.studio_id, images.image_url FROM studio_images images JOIN studios studios ON studios.id = images.studio_id WHERE studios.deleted_at IS NULL AND images.id IN ($placeholders)");
            $imagesQuery->execute($imageIds);
            $images = $imagesQuery->fetchAll(\PDO::FETCH_ASSOC);
            if (count($images) !== count($imageIds)) {
                Session::setFlash('error', 'One or more selected photos could not be found.');
                $this->redirect('/admin/studios/import');
            }
        } elseif ($deleteMode !== 'all') {
            Session::setFlash('error', 'Choose which studio photos to delete.');
            $this->redirect('/admin/studios/import');
        }

        if ($deleteMode === 'all') {
            $images = $db->query('SELECT id, studio_id, image_url FROM studio_images')->fetchAll(\PDO::FETCH_ASSOC);
        }
        if (!$images) {
            Session::setFlash('success', 'There are no photos to delete for that selection.');
            $this->redirect('/admin/studios/import');
        }

        try {
            $db->beginTransaction();
            if ($deleteMode === 'all') {
                $db->exec('DELETE FROM studio_images');
            } else {
                $deleteQuery = $db->prepare("DELETE FROM studio_images WHERE id IN ($placeholders)");
                $deleteQuery->execute($imageIds);
            }
            $db->commit();

            $remainingUploads = [];
            foreach ($db->query('SELECT image_url FROM studio_images')->fetchAll(\PDO::FETCH_COLUMN) as $remainingUrl) {
                $path = (string)parse_url((string)$remainingUrl, PHP_URL_PATH);
                if (preg_match('~(?:^|/)uploads/(studio_(?:\d+_\d{2}_)?[a-f0-9]{24}\.(?:jpe?g|png|webp))$~i', $path, $match)) {
                    $remainingUploads[strtolower($match[1])] = true;
                }
            }
            $uploadsDirectory = dirname(__DIR__, 2) . '/public/uploads/';
            $removedFiles = [];
            foreach ($images as $image) {
                $path = (string)parse_url((string)$image['image_url'], PHP_URL_PATH);
                if (!preg_match('~(?:^|/)uploads/(studio_(?:\d+_\d{2}_)?[a-f0-9]{24}\.(?:jpe?g|png|webp))$~i', $path, $match)) continue;
                $fileName = strtolower($match[1]);
                if (isset($remainingUploads[$fileName]) || isset($removedFiles[$fileName])) continue;
                $removedFiles[$fileName] = true;
                $filePath = $uploadsDirectory . basename($fileName);
                if (is_file($filePath)) @unlink($filePath);
            }

            $studioCount = count(array_unique(array_column($images, 'studio_id')));
            $scope = $deleteMode === 'all' ? 'across all studios' : 'from ' . $studioCount . ' studio(s)';
            Session::setFlash('success', 'Deleted ' . count($images) . ' photo(s) ' . $scope . '.');
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('[StudioImport] Studio photo deletion failed (' . get_class($error) . ', code ' . (string)$error->getCode() . ').');
            Session::setFlash('error', 'The selected studio photos could not be deleted. Please try again.');
        }

        $this->redirect('/admin/studios/import');
    }

    private function renderStudioImport(array $data): void {
        $data['photoCoverage'] = $this->getStudioPhotoCoverage();
        try {
            $data['totalStudioImages'] = (int)\App\Core\Database::getInstance()->query('SELECT COUNT(*) FROM studio_images')->fetchColumn();
        } catch (\Throwable $error) {
            $data['totalStudioImages'] = 0;
        }
        $this->view('admin/studio-import', array_merge(['pageTitle' => 'Import Studios'], $data), 'layouts/admin-sidebar');
    }

    private function getStudioPhotoCoverage(): array {
        try {
            $db = \App\Core\Database::getInstance();
            $rows = $db->query("SELECT studios.id, studios.name, studios.city, studios.phone, images.id AS image_id, images.image_url, images.is_primary
                FROM studios
                LEFT JOIN studio_images AS images ON images.studio_id = studios.id
                WHERE studios.deleted_at IS NULL
                ORDER BY studios.id DESC, images.is_primary DESC, images.id ASC")->fetchAll(\PDO::FETCH_ASSOC);
            $studios = [];
            foreach ($rows as $row) {
                $studioId = (int)$row['id'];
                if (!isset($studios[$studioId])) {
                    $studios[$studioId] = ['id' => $studioId, 'name' => (string)$row['name'], 'city' => (string)$row['city'], 'phone' => (string)($row['phone'] ?? ''), 'images' => []];
                }
                if (is_string($row['image_url'] ?? null) && trim($row['image_url']) !== '') {
                    $studios[$studioId]['images'][] = ['id' => (int)$row['image_id'], 'url' => trim($row['image_url']), 'primary' => !empty($row['is_primary'])];
                }
            }
            return array_values($studios);
        } catch (\Throwable $error) {
            error_log('[StudioImport] Photo coverage could not be loaded (' . get_class($error) . ').');
            return [];
        }
    }

    private function getActiveStudioOwners(): array {
        return \App\Core\Database::getInstance()->query("SELECT id, name, email, phone FROM users WHERE role = 'owner' AND status = 'active' ORDER BY name ASC")->fetchAll();
    }

    private function studioImportResultRow(array $row, string $status, array $errors, ?int $studioId = null, ?string $ownerName = null, ?string $ownerEmail = null): array {
        return [
            'row_number' => (int)$row['row_number'],
            'name' => (string)$row['data']['name'],
            'owner' => $ownerName ?? (string)($row['matched_owner_name'] ?: $row['data']['owner_name']),
            'owner_email' => $ownerEmail ?? (string)$row['data']['owner_email'],
            'email' => (string)$row['data']['email'],
            'city' => (string)$row['data']['city'],
            'category' => (string)$row['data']['category'],
            'rate' => (string)$row['data']['rent_per_hour'],
            'opening' => (string)$row['data']['opening_time'],
            'closing' => (string)$row['data']['closing_time'],
            'status' => $status,
            'studio_id' => $studioId,
            'errors' => array_values(array_unique($errors))
        ];
    }

    private function facilityKey(string $name): string {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($name));
        $key = strtolower((string)preg_replace('/[^a-z0-9]/', '', $ascii === false ? $name : $ascii));
        if (in_array($key, ['ac', 'aircon', 'airconditioning'], true)) return 'airconditioning';
        if (in_array($key, ['wifi', 'wirelessinternet'], true)) return 'wifi';
        return $key;
    }

    public function rateStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Your session expired. Refresh the page and try again.');
            $this->redirect('/admin/studios');
        }

        $studioId = (int)$id;
        $rating = filter_var($_POST['admin_rating'] ?? null, FILTER_VALIDATE_INT);
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || $rating === false || $rating < 1 || $rating > 5) {
            Session::setFlash('error', 'Choose a studio rating between 1 and 5 stars.');
            $this->redirect('/admin/studios');
        }

        $studioModel->update($studioId, ['admin_rating' => $rating]);
        Session::setFlash('success', 'Admin rating saved for ' . $studio['name'] . '.');
        $this->redirect('/admin/studios');
    }

    public function transferStudioOwnership(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Your session expired. Refresh the page and try again.');
            $this->redirect('/admin/studios');
        }

        $studioId = (int)$id;
        $ownerId = filter_var($_POST['owner_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || $ownerId === false) {
            Session::setFlash('error', 'Choose a valid studio and active studio owner.');
            $this->redirect('/admin/studios');
        }

        $db = \App\Core\Database::getInstance();
        $ownerQuery = $db->prepare("SELECT id, name FROM users WHERE id = :id AND role = 'owner' AND status = 'active' LIMIT 1");
        $ownerQuery->execute(['id' => $ownerId]);
        $owner = $ownerQuery->fetch();
        if (!$owner) {
            Session::setFlash('error', 'That account is not an active Studio Owner.');
            $this->redirect('/admin/studios');
        }
        if ((int)$studio['owner_id'] === (int)$owner['id']) {
            Session::setFlash('error', 'This studio is already assigned to that owner.');
            $this->redirect('/admin/studios');
        }

        $studioModel->update($studioId, ['owner_id' => (int)$owner['id']]);
        Session::setFlash('success', 'Ownership of ' . $studio['name'] . ' transferred to ' . $owner['name'] . '.');
        $this->redirect('/admin/studios');
    }

    public function showCreateStudio(): void {
        $db = \App\Core\Database::getInstance();
        $owners = $db->query("SELECT id, name, email FROM users WHERE role = 'owner' AND status = 'active' ORDER BY name ASC")->fetchAll();
        $facilities = $db->query("SELECT * FROM facilities ORDER BY name ASC")->fetchAll();

        $this->view('admin/studio-create', [
            'pageTitle' => 'Create Studio Listing (Admin)',
            'owners' => $owners,
            'facilities' => $facilities,
            'categories' => (new \App\Models\StudioCategory())->getNames()
        ], 'layouts/admin-sidebar');
    }

    public function storeStudio(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/admin/studios/create');
        }

        $whatsAppPhone = trim($_POST['phone'] ?? '');
        if (WhatsAppHelper::normalizeNumber($whatsAppPhone) === null) {
            Session::setFlash('error', 'Enter a valid studio WhatsApp number with its country code.');
            $this->redirect('/admin/studios/create');
        }

        $ownerId = (int)($_POST['owner_id'] ?? 0);
        if (!$ownerId) {
            Session::setFlash('error', 'Please select an owner to assign this studio to.');
            $this->redirect('/admin/studios/create');
        }

        $studioDetails = StudioDetailsHelper::validate($_POST, (new \App\Models\StudioCategory())->getNames());
        if ($studioDetails['errors']) {
            Session::setFlash('error', implode('<br>', $studioDetails['errors']));
            $this->redirect('/admin/studios/create');
        }

        // Studio photos are optional; cap uploads at the configured maximum.
        $uploadCheck = LocalUploadHelper::validateUploads($_FILES['images'] ?? []);
        if (!empty($uploadCheck['errors'])) {
            Session::setFlash('error', implode('<br>', $uploadCheck['errors']));
            $this->redirect('/admin/studios/create');
        }

        $studioModel = new Studio();
        $studioId = $studioModel->create(array_merge($studioDetails['data'], [
            'owner_id'     => $ownerId,
            'phone'        => $whatsAppPhone,
            'is_approved'  => 1, // Automatically approved when created by admin
            'is_verified'  => 1, // Automatically verified by admin
            'status'       => 'active'
        ]));

        // Upload images via local uploads
        $uploadedImages = [];
        foreach ($uploadCheck['files'] as $fileInfo) {
            $upResult = LocalUploadHelper::uploadImage($fileInfo);
            if ($upResult['success']) {
                $uploadedImages[] = $upResult;
            }
        }
        $studioModel->saveImages($studioId, $uploadedImages);

        // Sync facilities
        $facilities = $_POST['facilities'] ?? [];
        $studioModel->syncFacilities($studioId, $facilities);

        MailerHelper::sendStudioListingCreated($studioDetails['data']['email'], $studioDetails['data']['name'], $studioId);

        Session::setFlash('success', 'Studio created and published successfully by Administrator!');
        $this->redirect('/admin/studios');
    }

    public function editStudio(string $id): void {
        $studioId = (int)$id;
        $studio = (new Studio())->getDetails($studioId);
        if (!$studio || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/admin/studios');
        }

        $this->view('studios/edit', [
            'pageTitle' => 'Edit Studio Details',
            'studio' => $studio,
            'images' => (new Studio())->getImages($studioId),
            'categories' => (new \App\Models\StudioCategory())->getNames(),
            'formAction' => APP_URL . '/admin/studios/edit/' . $studioId,
            'backUrl' => APP_URL . '/admin/studios'
        ], 'layouts/admin-sidebar');
    }

    public function updateStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/admin/studios');
        }

        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/admin/studios');
        }

        $result = StudioDetailsHelper::validate($_POST, (new \App\Models\StudioCategory())->getNames());
        $errors = $result['errors'];
        $existingImages = $studioModel->getImages($studioId);
        $existingImageIds = array_fill_keys(array_map('intval', array_column($existingImages, 'id')), true);
        $deleteInput = $_POST['delete_images'] ?? [];
        $deleteImageIds = [];
        if (!is_array($deleteInput)) {
            $errors[] = 'Invalid image removal selection.';
        } else {
            foreach ($deleteInput as $imageId) {
                $imageId = is_scalar($imageId) ? filter_var($imageId, FILTER_VALIDATE_INT) : false;
                if ($imageId === false || !isset($existingImageIds[$imageId])) {
                    $errors[] = 'One of the selected studio photos could not be found.';
                    break;
                }
                $deleteImageIds[] = (int)$imageId;
            }
        }
        $primaryImageId = null;
        if (isset($_POST['primary_image_id']) && $_POST['primary_image_id'] !== '') {
            $primaryInput = filter_var($_POST['primary_image_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($primaryInput === false || !isset($existingImageIds[(int)$primaryInput]) || in_array((int)$primaryInput, $deleteImageIds, true)) {
                $errors[] = 'Choose a current studio photo as the cover photo.';
            } else {
                $primaryImageId = (int)$primaryInput;
            }
        }
        $uploadCheck = LocalUploadHelper::validateUploads($_FILES['images'] ?? [], MAX_STUDIO_IMAGES);
        $errors = array_merge($errors, $uploadCheck['errors']);
        $remainingImageCount = count($existingImages) - count(array_unique($deleteImageIds));
        if ($remainingImageCount + count($uploadCheck['files']) > MAX_STUDIO_IMAGES) {
            $errors[] = 'A studio can have no more than ' . MAX_STUDIO_IMAGES . ' images.';
        }
        if ($errors) {
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirect('/admin/studios/edit/' . $studioId);
        }

        $uploadedImages = [];
        foreach ($uploadCheck['files'] as $fileInfo) {
            $upload = LocalUploadHelper::uploadImage($fileInfo);
            if (empty($upload['success'])) {
                Session::setFlash('error', 'An image could not be uploaded. Studio details were not changed; please try again.');
                $this->redirect('/admin/studios/edit/' . $studioId);
            }
            $uploadedImages[] = $upload;
        }
        $studioModel->update($studioId, $result['data']);
        $studioModel->removeImages($studioId, $deleteImageIds);
        $studioModel->saveImages($studioId, $uploadedImages);
        if ($primaryImageId !== null) $studioModel->setPrimaryImage($studioId, $primaryImageId);
        Session::setFlash('success', 'Studio details and photos updated successfully.');
        $this->redirect('/admin/studios');
    }

    public function deleteStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/admin/studios');
        }

        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/admin/studios');
        }

        $studioModel->update($studioId, ['deleted_at' => date('Y-m-d H:i:s')]);
        Session::setFlash('success', 'Studio archived. Existing bookings and invoices were kept.');
        $this->redirect('/admin/studios');
    }

    public function restoreStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/admin/studios');
        }

        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if ($studio && !empty($studio['deleted_at'])) {
            $studioModel->update($studioId, ['deleted_at' => null]);
            Session::setFlash('success', 'Studio restored. Its previous active or paused status was retained.');
        } else {
            Session::setFlash('error', 'Archived studio not found.');
        }
        $this->redirect('/admin/studios');
    }

    public function toggleStudioVerification(string $id): void {
        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);

        if ($studio && empty($studio['deleted_at'])) {
            $newVerification = ($studio['is_verified'] == 1) ? 0 : 1;
            $studioModel->update($studioId, ['is_verified' => $newVerification]);
            Session::setFlash('success', 'Studio verification badge updated.');
        }
        $this->redirect('/admin/studios');
    }

    public function bookings(): void {
        $db = \App\Core\Database::getInstance();
        $sql = "SELECT b.*, s.name as studio_name, COALESCE(u.name, b.customer_name) as user_name FROM bookings b JOIN studios s ON b.studio_id = s.id LEFT JOIN users u ON b.user_id = u.id ORDER BY b.id DESC";
        $bookings = $db->query($sql)->fetchAll();

        $this->view('admin/bookings', [
            'pageTitle' => 'Platform Bookings',
            'bookings' => $bookings
        ], 'layouts/admin-sidebar');
    }

    public function reviews(): void {
        $db = \App\Core\Database::getInstance();
        $sql = "SELECT r.*, s.name as studio_name, u.name as user_name FROM reviews r JOIN studios s ON r.studio_id = s.id JOIN users u ON r.user_id = u.id ORDER BY r.id DESC";
        $reviews = $db->query($sql)->fetchAll();

        $this->view('admin/reviews', [
            'pageTitle' => 'Review Moderation',
            'reviews' => $reviews
        ], 'layouts/admin-sidebar');
    }

    public function toggleReviewStatus(string $id): void {
        $reviewId = (int)$id;
        $reviewModel = new Review();
        $review = $reviewModel->find($reviewId);

        if ($review) {
            $newStatus = ($review['status'] === 'approved') ? 'hidden' : 'approved';
            $reviewModel->update($reviewId, ['status' => $newStatus]);
            Session::setFlash('success', "Review visibility set to {$newStatus}.");
        }
        $this->redirect('/admin/reviews');
    }

    public function cms(): void {
        $cmsModel = new Cms();
        $pages = $cmsModel->all();

        $this->view('admin/cms', [
            'pageTitle' => 'CMS Page Management',
            'pages' => $pages
        ], 'layouts/admin-sidebar');
    }

    public function updateCms(): void {
        $slug = $_POST['slug'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';

        $cmsModel = new Cms();
        $cmsModel->updatePage($slug, $title, $content);

        Session::setFlash('success', "CMS page '{$title}' updated successfully.");
        $this->redirect('/admin/cms');
    }

    public function blogs(): void {
        $model = new BlogPost();
        $posts = $model->all('updated_at DESC');
        $this->view('admin/blogs', ['pageTitle' => 'Blog Management', 'posts' => $posts], 'layouts/admin-sidebar');
    }

    public function blogEditor(?string $id = null): void {
        $post = $id === null ? null : (new BlogPost())->find((int)$id);
        if ($id !== null && !$post) { Session::setFlash('error', 'That blog post could not be found.'); $this->redirect('/admin/blogs'); }
        $this->view('admin/blog-editor', ['pageTitle' => $post ? 'Edit Blog Post' : 'Write a Blog Post', 'post' => $post], 'layouts/admin-sidebar');
    }

    public function saveBlog(?string $id = null): void {
        $model = new BlogPost();
        $postId = $id === null ? null : (int)$id;
        $existing = $postId ? $model->find($postId) : null;
        if ($postId && !$existing) { Session::setFlash('error', 'That blog post could not be found.'); $this->redirect('/admin/blogs'); }

        $title = trim((string)($_POST['title'] ?? ''));
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        if ($slug === '') $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $cover = trim((string)($_POST['cover_image'] ?? ''));
        $coverUpload = $_FILES['cover_file'] ?? null;
        $hasCoverUpload = is_array($coverUpload) && (int)($coverUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        if ($title === '' || mb_strlen($title) > 180 || $slug === '' || mb_strlen($slug) > 200 || $excerpt === '' || mb_strlen($excerpt) > 320 || $content === '') {
            Session::setFlash('error', 'Add a title, short summary, and article text. Please keep the title and summary within their character limits.');
            $this->redirect($postId ? '/admin/blogs/edit/' . $postId : '/admin/blogs/create');
        }
        if (!empty($_POST['remove_cover'])) $cover = '';
        if (!$hasCoverUpload && $cover !== '' && (!filter_var($cover, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($cover, PHP_URL_SCHEME)), ['http','https'], true))) {
            Session::setFlash('error', 'The cover image must be a valid https:// or http:// image URL.');
            $this->redirect($postId ? '/admin/blogs/edit/' . $postId : '/admin/blogs/create');
        }
        if ($hasCoverUpload) {
            $uploadError = (int)($coverUpload['error'] ?? UPLOAD_ERR_NO_FILE);
            $mime = !empty($coverUpload['tmp_name']) && is_file($coverUpload['tmp_name']) ? mime_content_type($coverUpload['tmp_name']) : false;
            if ($uploadError !== UPLOAD_ERR_OK || (int)($coverUpload['size'] ?? 0) > MAX_IMAGE_SIZE_BYTES || !in_array($mime, ALLOWED_IMAGE_TYPES, true) || @getimagesize($coverUpload['tmp_name']) === false) {
                Session::setFlash('error', 'Choose a valid JPG, PNG, or WEBP image under ' . round(MAX_IMAGE_SIZE_BYTES / 1024 / 1024) . ' MB.');
                $this->redirect($postId ? '/admin/blogs/edit/' . $postId : '/admin/blogs/create');
            }
        }
        if ($model->slugExists($slug, $postId)) {
            Session::setFlash('error', 'That article link is already in use. Choose a different URL slug.');
            $this->redirect($postId ? '/admin/blogs/edit/' . $postId : '/admin/blogs/create');
        }
        $wasPublished = ($existing['status'] ?? '') === 'published';
        $oldCover = (string)($existing['cover_image'] ?? '');
        if ($hasCoverUpload) {
            $uploadedCover = LocalUploadHelper::uploadBlogCover(['tmp_name' => $coverUpload['tmp_name'], 'name' => $coverUpload['name'] ?? '', 'type' => $mime]);
            if (empty($uploadedCover['success'])) {
                Session::setFlash('error', $uploadedCover['message'] ?? 'Could not save the cover image.');
                $this->redirect($postId ? '/admin/blogs/edit/' . $postId : '/admin/blogs/create');
            }
            $cover = $uploadedCover['url'];
        }
        $data = ['title' => $title, 'slug' => $slug, 'excerpt' => $excerpt, 'content' => $content, 'cover_image' => $cover !== '' ? $cover : null,
            'status' => $status, 'published_at' => $status === 'published' ? (($wasPublished && !empty($existing['published_at'])) ? $existing['published_at'] : date('Y-m-d H:i:s')) : null,
            'author_id' => (int)Auth::id()];
        try {
            if ($postId) $model->update($postId, $data); else $model->create($data);
        } catch (\Throwable $error) {
            if (!empty($uploadedCover['url'])) LocalUploadHelper::deleteBlogCover($uploadedCover['url']);
            throw $error;
        }
        if ($oldCover !== '' && $oldCover !== $cover) LocalUploadHelper::deleteBlogCover($oldCover);
        Session::setFlash('success', $status === 'published' ? 'Your article is live on the website.' : 'Draft saved. You can publish it whenever it is ready.');
        $this->redirect('/admin/blogs');
    }

    public function deleteBlog(string $id): void {
        $model = new BlogPost();
        $post = $model->find((int)$id);
        if ($post && $model->delete((int)$id)) {
            LocalUploadHelper::deleteBlogCover((string)($post['cover_image'] ?? ''));
            Session::setFlash('success', 'Blog post and its uploaded cover image deleted.');
        }
        else Session::setFlash('error', 'That blog post could not be found.');
        $this->redirect('/admin/blogs');
    }

    public function notifications(): void {
        $this->view('admin/notifications', [
            'pageTitle' => 'Notification & Broadcast Center'
        ], 'layouts/admin-sidebar');
    }

    public function sendBroadcast(): void {
        $targetRole = $_POST['target_role'] ?? 'all';
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $db = \App\Core\Database::getInstance();
        $sql = "SELECT id, email, name FROM users WHERE 1=1";
        if ($targetRole !== 'all') {
            $sql .= " AND role = '" . addslashes($targetRole) . "'";
        }
        $users = $db->query($sql)->fetchAll();

        foreach ($users as $u) {
            Notification::createNotification($u['id'], $subject, $message, '#', 'info');
            MailerHelper::send($u['email'], $u['name'], $subject, "<p>{$message}</p>");
        }

        Session::setFlash('success', "Broadcast announcement sent to " . count($users) . " users.");
        $this->redirect('/admin/notifications');
    }

    public function exportSystemReport(): void {
        $type = $_GET['type'] ?? 'bookings';
        $format = $_GET['format'] ?? 'excel';
        $studioId = isset($_GET['studio_id']) ? (int)$_GET['studio_id'] : null;

        $db = \App\Core\Database::getInstance();

        if ($type === 'users') {
            $data = $db->query("SELECT id, name, email, phone, role, status, created_at FROM users WHERE role = 'user' ORDER BY created_at DESC")->fetchAll();
            $headers = ['User ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Registered At'];
            $file = 'StudioOnRent_Users_Export';
        } elseif ($type === 'studios') {
            $data = $db->query("SELECT s.id, s.name, s.category, s.city, s.state, s.hourly_rate, u.name as owner, u.email as owner_email, s.status, s.is_verified, s.is_approved, (SELECT COUNT(*) FROM bookings b WHERE b.studio_id=s.id) AS booking_count, (SELECT COALESCE(SUM(b.final_amount),0) FROM bookings b WHERE b.studio_id=s.id AND b.payment_status='paid') AS paid_revenue FROM studios s JOIN users u ON s.owner_id = u.id ORDER BY s.id DESC")->fetchAll();
            $headers = ['Studio ID', 'Studio Name', 'Category', 'City', 'State', 'Hourly Rate', 'Owner', 'Owner Email', 'Status', 'Verified', 'Approved', 'Booking Count', 'Paid Revenue'];
            $file = 'StudioOnRent_Studios_Export';
        } else {
            // Bookings export — optionally filtered by studio
            if ($studioId) {
                $stmt = $db->prepare("SELECT b.booking_number, s.name as studio, b.customer_name, b.customer_email, b.customer_phone, b.booking_date, b.start_time, b.end_time, b.total_hours, b.base_price, b.final_amount, b.status, b.payment_status, b.payment_method FROM bookings b JOIN studios s ON b.studio_id = s.id WHERE b.studio_id = :sid ORDER BY b.id DESC");
                $stmt->execute(['sid' => $studioId]);
                $data = $stmt->fetchAll();
                $studioName = $db->prepare("SELECT name FROM studios WHERE id = :id");
                $studioName->execute(['id' => $studioId]);
                $sName = $studioName->fetchColumn();
                if (!$sName) { http_response_code(404); exit('Studio not found'); }
                $file = 'StudioOnRent_Bookings_' . preg_replace('/[^A-Za-z0-9_]/', '_', $sName);
            } else {
                $data = $db->query("SELECT b.booking_number, s.name as studio, b.customer_name, b.customer_email, b.customer_phone, b.booking_date, b.start_time, b.end_time, b.total_hours, b.base_price, b.final_amount, b.status, b.payment_status, b.payment_method FROM bookings b JOIN studios s ON b.studio_id = s.id ORDER BY b.id DESC")->fetchAll();
                $file = 'StudioOnRent_Revenue_Export';
            }
            $headers = ['Booking Number', 'Studio Name', 'Customer Name', 'Customer Email', 'Customer Phone', 'Booking Date', 'Start Time', 'End Time', 'Total Hours', 'Base Price', 'Final Amount', 'Status', 'Payment Status', 'Payment Method'];
        }

        if ($format === 'csv') {
            ExportHelper::exportCsv($data, $headers, $file . '.csv');
        } else {
            ExportHelper::exportExcel($data, $headers, $file . '.xlsx');
        }
    }
}
