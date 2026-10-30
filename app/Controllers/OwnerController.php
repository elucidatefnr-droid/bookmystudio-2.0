<?php
/**
 * StudioHub Studio Owner Dashboard Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\CSRF;
use App\Models\Studio;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Coupon;
use App\Models\Notification;
use App\Helpers\LocalUploadHelper;
use App\Helpers\ExportHelper;
use App\Helpers\WhatsAppHelper;
use App\Helpers\StudioDetailsHelper;

class OwnerController extends Controller {

    public function __construct() {
        Auth::requireRole('owner', '/login');
    }

    public function dashboard(): void {
        $ownerId = Auth::id();
        $bookingModel = new Booking();
        $stats = $bookingModel->getOwnerStats($ownerId);

        $studioModel = new Studio();
        $studios = $studioModel->getByOwner($ownerId);
        $studioProfileProgress = [];
        foreach ($studios as $studio) {
            $checks = [
                'Studio name' => trim((string)($studio['name'] ?? '')) !== '',
                'Category' => trim((string)($studio['category'] ?? '')) !== '',
                'Address' => trim((string)($studio['address'] ?? '')) !== '',
                'City and state' => trim((string)($studio['city'] ?? '')) !== '' && trim((string)($studio['state'] ?? '')) !== '',
                'Contact phone' => trim((string)($studio['phone'] ?? '')) !== '',
                'Contact email' => trim((string)($studio['email'] ?? '')) !== '',
                'Opening hours' => trim((string)($studio['opening_time'] ?? '')) !== '' && trim((string)($studio['closing_time'] ?? '')) !== '',
                'Map location' => trim((string)($studio['google_map_link'] ?? '')) !== ''
                    || (is_numeric($studio['latitude'] ?? null) && is_numeric($studio['longitude'] ?? null)),
            ];
            $done = count(array_filter($checks));
            $studioProfileProgress[(int)$studio['id']] = [
                'name' => (string)$studio['name'],
                'location' => trim(implode(', ', array_filter([trim((string)($studio['city'] ?? '')), trim((string)($studio['state'] ?? ''))]))),
                'image' => (string)($studio['primary_image'] ?? ''),
                'percent' => (int)round($done / count($checks) * 100),
                'done' => $done,
                'total' => count($checks),
                'checks' => $checks,
            ];
        }

        $studioIds = array_map(static fn(array $studio): int => (int)$studio['id'], $studios);
        $studioBookingGroups = [];
        foreach ($studios as $studio) {
            $studio['booking_count'] = 0;
            $studioBookingGroups[(int)$studio['id']] = $studio;
        }
        if ($studioIds) {
            $placeholders = implode(',', array_fill(0, count($studioIds), '?'));
            $bookingCounts = $bookingModel->query("SELECT studio_id, COUNT(*) AS booking_count FROM bookings WHERE studio_id IN ($placeholders) GROUP BY studio_id", $studioIds);
            foreach ($bookingCounts as $bookingCount) {
                $studioId = (int)$bookingCount['studio_id'];
                if (isset($studioBookingGroups[$studioId])) $studioBookingGroups[$studioId]['booking_count'] = (int)$bookingCount['booking_count'];
            }
        }
        uasort($studioBookingGroups, static fn(array $a, array $b): int => ((int)$b['booking_count'] <=> (int)$a['booking_count']) ?: strcasecmp((string)$a['name'], (string)$b['name']));

        $selectedStudioId = filter_var($_GET['studio_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $selectedStudioId = $selectedStudioId !== false && isset($studioBookingGroups[$selectedStudioId]) ? (int)$selectedStudioId : 0;
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $page === false ? 1 : (int)$page;
        $perPage = 10;
        $selectedStudio = $studioBookingGroups[$selectedStudioId] ?? null;
        $selectedStudioBookings = [];
        $totalBookingPages = 1;
        if ($selectedStudio) {
            $totalBookingPages = max(1, (int)ceil($selectedStudio['booking_count'] / $perPage));
            $page = min($page, $totalBookingPages);
            $offset = ($page - 1) * $perPage;
            $selectedStudioBookings = $bookingModel->query(
                'SELECT b.* FROM bookings b WHERE b.studio_id = :studio_id ORDER BY b.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
                ['studio_id' => $selectedStudioId]
            );
        }

        $reviewModel = new Review();
        $recentReviews = array_slice($reviewModel->getOwnerReviews($ownerId), 0, 5);

        $this->view('owner/dashboard', [
            'pageTitle' => 'Studio Owner Dashboard',
            'stats' => $stats,
            'studios' => $studios,
            'studioProfileProgress' => $studioProfileProgress,
            'studioBookingGroups' => $studioBookingGroups,
            'selectedStudioId' => $selectedStudioId,
            'selectedStudio' => $selectedStudio,
            'selectedStudioBookings' => $selectedStudioBookings,
            'bookingPage' => $page,
            'totalBookingPages' => $totalBookingPages,
            'recentReviews' => $recentReviews
        ], 'layouts/owner-sidebar');
    }

    public function support(): void {
        $this->view('dashboard/support', [
            'pageTitle' => 'Help & Support',
            'supportRole' => 'owner',
            'supportHome' => APP_URL . '/owner/dashboard',
            'supportLinks' => [
                ['label' => 'Booking requests', 'description' => 'Review and manage customer reservations.', 'url' => APP_URL . '/owner/bookings', 'icon' => 'bi-inbox'],
                ['label' => 'My studios', 'description' => 'Edit studio details, photos, and pricing.', 'url' => APP_URL . '/owner/studios', 'icon' => 'bi-building'],
                ['label' => 'Calendar & slots', 'description' => 'Update your studio availability.', 'url' => APP_URL . '/owner/calendar', 'icon' => 'bi-calendar3'],
            ],
            'supportFaqs' => [
                ['question' => 'Where can I manage booking requests?', 'answer' => 'Open Booking Requests in the dashboard menu to review customer details and manage each reservation.'],
                ['question' => 'How do I update my studio listing or photos?', 'answer' => 'Open My Studios, choose the studio, and select Edit. Save your changes to update the listing.'],
                ['question' => 'How do I change available dates and time slots?', 'answer' => 'Open Calendar & Slots from the dashboard menu to manage availability and blocked dates.'],
            ],
        ], 'layouts/owner-sidebar');
    }

    public function invoice(string $id): void {
        $booking = (new Booking())->getBookingDetails((int)$id);
        if (!$booking || (int)$booking['owner_id'] !== (int)Auth::id()) {
            Session::setFlash('error', 'Unauthorized access to invoice.');
            $this->redirect('/owner/bookings');
        }
        $this->view('user/invoice', ['pageTitle' => 'Booking Invoice ' . $booking['booking_number'], 'booking' => $booking], 'layouts/plain');
    }

    public function studios(): void {
        $studioModel = new Studio();
        $studios = $studioModel->getByOwner(Auth::id());
        $allFacilities = \App\Core\Database::getInstance()->query('SELECT * FROM facilities ORDER BY name')->fetchAll();

        $this->view('owner/studios', [
            'pageTitle' => 'My Studio Listings',
            'studios' => $studios,
            'allFacilities' => $allFacilities
        ], 'layouts/owner-sidebar');
    }

    public function showCreateStudio(): void {
        if (!(new Studio())->getByOwner(Auth::id())) {
            $this->redirect('/owner/studios/setup');
        }
        $this->renderStudioCreateForm(false);
    }

    public function showFirstStudioSetup(): void {
        if ((new Studio())->getByOwner(Auth::id())) {
            $this->redirect('/owner/dashboard');
        }
        $this->renderStudioCreateForm(true);
    }

    private function renderStudioCreateForm(bool $isFirstStudioSetup): void {
        $db = \App\Core\Database::getInstance();
        $facilities = $db->query("SELECT * FROM facilities ORDER BY name ASC")->fetchAll();
        $submissionTokens = Session::get('owner_studio_create_tokens', []);
        if (!is_array($submissionTokens)) $submissionTokens = [];
        $submissionTokens = array_filter($submissionTokens, static fn($expiresAt): bool => is_int($expiresAt) && $expiresAt > time());
        $studioSubmissionToken = bin2hex(random_bytes(24));
        $submissionTokens[$studioSubmissionToken] = time() + 3600;
        if (count($submissionTokens) > 10) $submissionTokens = array_slice($submissionTokens, -10, null, true);
        Session::set('owner_studio_create_tokens', $submissionTokens);

        $this->view('owner/studio-create', [
            'pageTitle' => $isFirstStudioSetup ? 'Set Up Your Studio' : 'Create Studio Listing',
            'facilities' => $facilities,
            'categories' => (new \App\Models\StudioCategory())->getNames(),
            'studioSubmissionToken' => $studioSubmissionToken,
            'isFirstStudioSetup' => $isFirstStudioSetup,
        ], 'layouts/owner-sidebar');
    }

    public function storeStudio(): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/studios/create');
        }
        $submissionToken = trim((string)($_POST['studio_submission_token'] ?? ''));
        $submissionTokens = Session::get('owner_studio_create_tokens', []);
        if (!is_array($submissionTokens) || $submissionToken === ''
            || !isset($submissionTokens[$submissionToken]) || (int)$submissionTokens[$submissionToken] < time()) {
            Session::setFlash('info', 'This studio form was already submitted or has expired. Check your studio list before trying again.');
            $this->redirect('/owner/studios');
        }
        unset($submissionTokens[$submissionToken]);
        Session::set('owner_studio_create_tokens', $submissionTokens);

        $whatsAppPhone = trim($_POST['phone'] ?? '');
        if (WhatsAppHelper::normalizeNumber($whatsAppPhone) === null) {
            Session::setFlash('error', 'Enter a valid studio WhatsApp number with its country code.');
            $this->redirect('/owner/studios/create');
        }
        $studioInput = $_POST;
        $studioInput['equipment'] = $this->normalizeEquipmentInput($studioInput['equipment'] ?? []);
        $studioInput['phone'] = $whatsAppPhone;
        $studioResult = StudioDetailsHelper::validate($studioInput, (new \App\Models\StudioCategory())->getNames());
        if ($studioResult['errors']) {
            Session::setFlash('error', implode('<br>', $studioResult['errors']));
            $this->redirect('/owner/studios/create');
        }
        $uploadCheck = LocalUploadHelper::validateUploads($_FILES['images'] ?? []);
        if (!empty($uploadCheck['errors'])) {
            Session::setFlash('error', implode('<br>', $uploadCheck['errors']));
            $this->redirect('/owner/studios/create');
        }
        $facilityIds = array_values(array_unique(array_map('intval', $_POST['facilities'] ?? [])));
        if ($facilityIds) {
            $db = \App\Core\Database::getInstance();
            $check = $db->prepare('SELECT COUNT(*) FROM facilities WHERE id IN (' . implode(',', array_fill(0, count($facilityIds), '?')) . ')');
            $check->execute($facilityIds);
            if ((int)$check->fetchColumn() !== count($facilityIds)) { Session::setFlash('error', 'Invalid facility selection.'); $this->redirect('/owner/studios/create'); }
        }
        $studioModel = new Studio();
        $studioId = $studioModel->create(array_merge($studioResult['data'], [
            'owner_id' => Auth::id(),
            'is_approved' => 1,
            'is_verified' => 0,
            'status' => 'active'
        ]));
        $uploadedImages = [];
        foreach ($uploadCheck['files'] as $fileInfo) {
            $result = LocalUploadHelper::uploadImage($fileInfo);
            if ($result['success']) $uploadedImages[] = $result;
        }
        $studioModel->saveImages($studioId, $uploadedImages);
        $studioModel->syncFacilities($studioId, $facilityIds);
        \App\Helpers\MailerHelper::sendStudioListingCreated($studioResult['data']['email'], $studioResult['data']['name'], $studioId);
        Session::setFlash('success', 'Studio created and published. You can manage it from My Studios.');
        $this->redirect('/owner/studios');
    }

    public function editStudio(string $id): void {
        $studioId = (int)$id;
        $studio = (new Studio())->getDetails($studioId);
        if (!$studio || (int)$studio['owner_id'] !== (int)Auth::id() || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/owner/studios');
        }

        $this->view('studios/edit', [
            'pageTitle' => 'Edit Studio Details',
            'studio' => $studio,
            'images' => (new Studio())->getImages($studioId),
            'categories' => (new \App\Models\StudioCategory())->getNames(),
            'formAction' => APP_URL . '/owner/studios/edit/' . $studioId,
            'backUrl' => APP_URL . '/owner/studios'
        ], 'layouts/owner-sidebar');
    }

    public function updateStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/studios');
        }

        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || (int)$studio['owner_id'] !== (int)Auth::id() || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/owner/studios');
        }

        $studioInput = $_POST;
        $studioInput['equipment'] = $this->normalizeEquipmentInput($studioInput['equipment'] ?? []);
        $result = StudioDetailsHelper::validate($studioInput, (new \App\Models\StudioCategory())->getNames());
        $errors = $result['errors'];
        $existingImages = $studioModel->getImages($studioId);
        $existingImageIds = array_fill_keys(array_map('intval', array_column($existingImages, 'id')), true);
        $deleteInput = $_POST['delete_images'] ?? [];
        $deleteImageIds = [];
        if (!is_array($deleteInput)) {
            $errors[] = 'Invalid image removal selection.';
        } else {
            foreach ($deleteInput as $imageId) {
                if (!is_scalar($imageId)) {
                    $errors[] = 'Invalid image removal selection.';
                    break;
                }
                $imageId = filter_var($imageId, FILTER_VALIDATE_INT);
                if ($imageId === false || !isset($existingImageIds[$imageId])) {
                    $errors[] = 'One of the selected studio images could not be found.';
                    break;
                }
                $deleteImageIds[] = (int)$imageId;
            }
        }
        $primaryImageId = null;
        if (isset($_POST['primary_image_id']) && $_POST['primary_image_id'] !== '') {
            $primaryInput = filter_var($_POST['primary_image_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($primaryInput === false || !isset($existingImageIds[(int)$primaryInput]) || in_array((int)$primaryInput, $deleteImageIds, true)) {
                $errors[] = 'Choose a current studio photo as the cover image.';
            } else {
                $primaryImageId = (int)$primaryInput;
            }
        }

        $uploadCheck = LocalUploadHelper::validateUploads($_FILES['images'] ?? [], MAX_STUDIO_IMAGES);
        $errors = array_merge($errors, $uploadCheck['errors']);
        if (!$errors) {
            $remainingImageCount = count($existingImages) - count(array_unique($deleteImageIds));
            $finalImageCount = $remainingImageCount + count($uploadCheck['files']);
            if ($finalImageCount > MAX_STUDIO_IMAGES) {
                $errors[] = 'A studio can have no more than ' . MAX_STUDIO_IMAGES . ' images. Remove an image before adding another.';
            }
        }

        if ($errors) {
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirect('/owner/studios/edit/' . $studioId);
        }

        $uploadedImages = [];
        foreach ($uploadCheck['files'] as $fileInfo) {
            $upload = LocalUploadHelper::uploadImage($fileInfo);
            if (empty($upload['success'])) {
                Session::setFlash('error', 'An image could not be uploaded. Studio details were not changed; please try again.');
                $this->redirect('/owner/studios/edit/' . $studioId);
            }
            $uploadedImages[] = $upload;
        }

        $studioModel->update($studioId, $result['data']);
        $studioModel->removeImages($studioId, $deleteImageIds);
        $studioModel->saveImages($studioId, $uploadedImages);
        if ($primaryImageId !== null) $studioModel->setPrimaryImage($studioId, $primaryImageId);
        Session::setFlash('success', 'Studio details and images updated successfully.');
        $this->redirect('/owner/studios');
    }

    public function deleteStudio(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/studios');
        }

        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || (int)$studio['owner_id'] !== (int)Auth::id() || !empty($studio['deleted_at'])) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/owner/studios');
        }

        $studioModel->update($studioId, ['deleted_at' => date('Y-m-d H:i:s')]);
        Session::setFlash('success', 'Studio removed from your listings. Existing bookings and invoices were kept.');
        $this->redirect('/owner/studios');
    }

    public function toggleVisibility(string $id): void {
        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);

        if ($studio && (int)$studio['owner_id'] === (int)Auth::id() && empty($studio['deleted_at']) && !empty($studio['is_approved'])) {
            $newStatus = ($studio['status'] === 'active') ? 'paused' : 'active';
            $studioModel->update($studioId, ['status' => $newStatus]);
            Session::setFlash('success', "Studio listing status changed to {$newStatus}.");
        }
        $this->redirect('/owner/studios');
    }

    public function calendar(): void {
        $studioModel = new Studio();
        $studios = $studioModel->getByOwner(Auth::id());
        $ownerId = Auth::id();
        $selectedStudioId = (int)($_GET['studio_id'] ?? ($studios[0]['id'] ?? 0));

        $bookingModel = new Booking();
        $selectedStudio = $selectedStudioId ? $studioModel->find($selectedStudioId) : null;
        if ($selectedStudioId && (!$selectedStudio || !empty($selectedStudio['deleted_at']) || (int)$selectedStudio['owner_id'] !== (int)$ownerId)) { $selectedStudioId = 0; $selectedStudio = null; }
        $bookings = $selectedStudioId ? $bookingModel->query("SELECT * FROM bookings WHERE studio_id = :sid AND booking_date >= CURRENT_DATE", ['sid' => $selectedStudioId]) : [];
        $blockedDates = $selectedStudioId ? $bookingModel->query("SELECT * FROM blocked_dates WHERE studio_id = :sid", ['sid' => $selectedStudioId]) : [];

        $this->view('owner/calendar', [
            'pageTitle' => 'Studio Availability & Calendar',
            'studios' => $studios,
            'selectedStudioId' => $selectedStudioId,
            'bookings' => $bookings,
            'blockedDates' => $blockedDates
        ], 'layouts/owner-sidebar');
    }

    public function createManualBooking(): void {
        $studioId  = (int)($_POST['studio_id'] ?? 0);
        $date      = $_POST['booking_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime   = $_POST['end_time'] ?? '';
        $name      = trim($_POST['customer_name'] ?? '');
        $email     = trim($_POST['customer_email'] ?? '');
        $phone     = trim($_POST['customer_phone'] ?? '');
        $customHourlyRate = $_POST['custom_hourly_rate'] ?? '';
        $paymentStatus = $_POST['payment_status'] ?? 'unpaid';

        if (!$date || !$startTime || !$endTime || strtotime($date) < strtotime(date('Y-m-d')) || strtotime($endTime) <= strtotime($startTime)) {
            Session::setFlash('error', 'Choose today or a future date and a valid time range.');
            $this->redirect('/owner/calendar');
        }
        if (!is_numeric($customHourlyRate) || (float)$customHourlyRate <= 0 || (float)$customHourlyRate > 10000000) {
            Session::setFlash('error', 'Enter the agreed custom hourly price for this offline booking.');
            $this->redirect('/owner/calendar?studio_id=' . $studioId);
        }
        if (!in_array($paymentStatus, ['paid', 'unpaid'], true)) {
            Session::setFlash('error', 'Choose whether the offline booking has been paid.');
            $this->redirect('/owner/calendar?studio_id=' . $studioId);
        }

        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || (int)$studio['owner_id'] !== (int)Auth::id()) {
            Session::setFlash('error', 'Invalid studio selection.');
            $this->redirect('/owner/calendar');
        }

        $bookingModel = new Booking();
        if ($bookingModel->checkSlotConflict($studioId, $date, $startTime, $endTime)) {
            Session::setFlash('error', 'Selected slot conflicts with an existing booking or blocked date.');
            $this->redirect('/owner/calendar?studio_id=' . $studioId);
        }

        $t1 = strtotime($startTime);
        $t2 = strtotime($endTime);
        $hours = round(($t2 - $t1) / 3600, 2);
        $hourlyRate = round((float)$customHourlyRate, 2);
        $basePrice = $hours * $hourlyRate;
        $finalAmount = $basePrice;

        $bookingModel->create([
            'booking_number' => $bookingModel->generateBookingNumber(),
            'user_id' => null,
            'studio_id' => $studioId,
            'booking_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'total_hours' => $hours,
            'hourly_rate' => $hourlyRate,
            'base_price' => $basePrice,
            'tax_amount' => 0,
            'final_amount' => $finalAmount,
            'status' => 'confirmed',
            'payment_status' => $paymentStatus,
            'payment_method' => 'offline_cash',
            'created_by' => 'owner',
            'customer_name' => $name,
            'customer_email' => $email,
            'customer_phone' => $phone,
            'notes' => 'Offline walk-in customer booking. Custom hourly rate set by studio owner.'
        ]);

        Session::setFlash('success', 'Manual booking created successfully for ' . $name);
        $this->redirect('/owner/calendar?studio_id=' . $studioId);
    }

    public function blockDates(): void {
        $studioId  = (int)($_POST['studio_id'] ?? 0);
        $studio = (new Studio())->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || (int)$studio['owner_id'] !== (int)Auth::id() || empty($studio['is_approved'])) { Session::setFlash('error', 'Invalid studio selection.'); $this->redirect('/owner/calendar'); }
        $date      = $_POST['block_date'] ?? '';
        if (!$date || strtotime($date) < strtotime(date('Y-m-d'))) { Session::setFlash('error', 'Choose today or a future date to block.'); $this->redirect('/owner/calendar?studio_id=' . $studioId); }
        $startTime = !empty($_POST['start_time']) ? $_POST['start_time'] : null;
        $endTime   = !empty($_POST['end_time']) ? $_POST['end_time'] : null;
        if (($startTime && !$endTime) || (!$startTime && $endTime) || ($startTime && $endTime && strtotime($endTime) <= strtotime($startTime))) { Session::setFlash('error', 'Enter a valid time range, or leave both times empty to block the full day.'); $this->redirect('/owner/calendar?studio_id=' . $studioId); }
        $reason    = trim($_POST['reason'] ?? 'Maintenance Day');

        $db = \App\Core\Database::getInstance();
        $db->prepare("INSERT INTO blocked_dates (studio_id, block_date, start_time, end_time, reason) VALUES (:sid, :bdate, :stime, :etime, :reason)")
           ->execute([
               'sid' => $studioId,
               'bdate' => $date,
               'stime' => $startTime,
               'etime' => $endTime,
               'reason' => $reason
           ]);

        Session::setFlash('success', 'Time slot / date blocked successfully.');
        $this->redirect('/owner/calendar?studio_id=' . $studioId);
    }

    public function coupons(): void {
        $couponModel = new Coupon();
        $coupons = $couponModel->getOwnerCoupons(Auth::id());

        $studioModel = new Studio();
        $studios = $studioModel->getByOwner(Auth::id());

        $this->view('owner/coupons', [
            'pageTitle' => 'Coupons & Discounts',
            'coupons' => $coupons,
            'studios' => $studios
        ], 'layouts/owner-sidebar');
    }

    public function storeCoupon(): void {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $type = $_POST['discount_type'] ?? 'percentage';
        $value = (float)($_POST['discount_value'] ?? 0);
        $minAmt = (float)($_POST['min_booking_amount'] ?? 0);
        $studioId = !empty($_POST['studio_id']) ? (int)$_POST['studio_id'] : null;

        $couponModel = new Coupon();
        $couponModel->create([
            'owner_id' => Auth::id(),
            'studio_id' => $studioId,
            'code' => $code,
            'discount_type' => $type,
            'discount_value' => $value,
            'min_booking_amount' => $minAmt,
            'valid_until' => $_POST['valid_until'] ?? null,
            'usage_limit' => (int)($_POST['usage_limit'] ?? 100),
            'is_active' => 1
        ]);

        Session::setFlash('success', 'Discount coupon created!');
        $this->redirect('/owner/coupons');
    }

    public function bookings(): void {
        $bookingModel = new Booking();
        $bookings = $bookingModel->getOwnerBookings(Auth::id());

        $this->view('owner/bookings', [
            'pageTitle' => 'Booking Requests',
            'bookings' => $bookings
        ], 'layouts/owner-sidebar');
    }

    public function updateBookingStatus(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) { Session::setFlash('error', 'Invalid security token.'); $this->redirect('/owner/bookings'); }
        $bookingId = (int)$id;
        $status = $_POST['status'] ?? 'confirmed';
        $paymentStatus = $_POST['payment_status'] ?? null;

        $bookingModel = new Booking();
        $booking = $bookingModel->find($bookingId);

        $ownedStudioIds = array_map('intval', array_column((new Studio())->query('SELECT id FROM studios WHERE owner_id = :owner_id', ['owner_id' => Auth::id()]), 'id'));
        if ($booking && in_array($status, ['confirmed', 'rejected', 'completed', 'cancelled'], true) && in_array((int)$booking['studio_id'], $ownedStudioIds, true)) {
            if ($booking['status'] === 'pending' && !in_array($status, ['confirmed', 'rejected'], true)) { Session::setFlash('error', 'Pending bookings can only be confirmed or rejected.'); $this->redirect('/owner/bookings'); }
            if ($booking['status'] === 'pending' && $status === 'confirmed' && (float)($booking['hourly_rate'] ?? 0) <= 0) { Session::setFlash('error', 'Add a price quote before accepting this booking request.'); $this->redirect('/owner/bookings'); }
            if ($booking['status'] !== 'confirmed' && in_array($status, ['completed', 'cancelled'], true)) { Session::setFlash('error', 'Only confirmed bookings can be completed or cancelled.'); $this->redirect('/owner/bookings'); }
            $updates = ['status' => $status];
            if ($status === 'confirmed' && $paymentStatus !== null) {
                if (!in_array($paymentStatus, ['paid', 'unpaid'], true)) {
                    Session::setFlash('error', 'Choose Paid or Unpaid for this booking.');
                    $this->redirect('/owner/bookings');
                }
                $updates['payment_status'] = $paymentStatus;
            }
            $bookingModel->update($bookingId, $updates);
            if ($booking['user_id']) {
                Notification::createNotification($booking['user_id'], "Booking Status Updated", "Your booking #{$booking['booking_number']} is now {$status}.", "/user/bookings", "info");
            }
            Session::setFlash('success', "Booking status updated to {$status}.");
        }
        $this->redirect('/owner/bookings');
    }

    public function updateBookingQuote(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/bookings');
        }

        $hourlyRate = $_POST['quote_hourly_rate'] ?? '';
        if (!is_numeric($hourlyRate) || (float)$hourlyRate <= 0 || (float)$hourlyRate > 10000000) {
            Session::setFlash('error', 'Enter a valid hourly quote.');
            $this->redirect('/owner/bookings');
        }

        $bookingModel = new Booking();
        $booking = $bookingModel->queryOne(
            "SELECT b.id, b.booking_number, b.user_id, b.total_hours FROM bookings b
             JOIN studios s ON s.id = b.studio_id
             WHERE b.id = :id AND s.owner_id = :owner_id AND b.created_by = 'user' AND b.status = 'pending' LIMIT 1",
            ['id' => (int)$id, 'owner_id' => Auth::id()]
        );
        if (!$booking) {
            Session::setFlash('error', 'Pending customer booking request not found.');
            $this->redirect('/owner/bookings');
        }

        $hourlyRate = round((float)$hourlyRate, 2);
        $basePrice = round((float)$booking['total_hours'] * $hourlyRate, 2);
        $bookingModel->update((int)$booking['id'], [
            'hourly_rate' => $hourlyRate,
            'base_price' => $basePrice,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'final_amount' => $basePrice
        ]);

        if (!empty($booking['user_id'])) {
            Notification::createNotification(
                (int)$booking['user_id'],
                'Studio sent a price quote',
                "The studio quoted ₹" . number_format($hourlyRate, 2) . " per hour for booking #{$booking['booking_number']}. Review your booking details.",
                '/user/bookings',
                'info'
            );
        }
        Session::setFlash('success', 'Price quote saved. You can now accept the booking request.');
        $this->redirect('/owner/bookings');
    }

    public function updateBookingPaymentStatus(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/bookings');
        }

        $paymentStatus = $_POST['payment_status'] ?? '';
        if (!in_array($paymentStatus, ['paid', 'unpaid', 'refunded'], true)) {
            Session::setFlash('error', 'Choose a valid payment status.');
            $this->redirect('/owner/bookings');
        }

        $bookingModel = new Booking();
        $booking = $bookingModel->queryOne(
            'SELECT b.id, b.booking_number, b.user_id FROM bookings b JOIN studios s ON s.id = b.studio_id WHERE b.id = :id AND s.owner_id = :owner_id LIMIT 1',
            ['id' => (int)$id, 'owner_id' => Auth::id()]
        );
        if (!$booking) {
            Session::setFlash('error', 'Booking not found.');
            $this->redirect('/owner/bookings');
        }

        $bookingModel->update((int)$booking['id'], ['payment_status' => $paymentStatus]);
        if (!empty($booking['user_id'])) {
            Notification::createNotification(
                (int)$booking['user_id'],
                'Booking payment status updated',
                "Payment for booking #{$booking['booking_number']} is now {$paymentStatus}.",
                '/user/bookings',
                'info'
            );
        }
        Session::setFlash('success', 'Booking payment status updated.');
        $this->redirect('/owner/bookings');
    }

    public function updateOfflineBookingPrice(string $id): void {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/bookings');
        }

        $hourlyRate = $_POST['custom_hourly_rate'] ?? '';
        if (!is_numeric($hourlyRate) || (float)$hourlyRate <= 0 || (float)$hourlyRate > 10000000) {
            Session::setFlash('error', 'Enter a valid agreed hourly price.');
            $this->redirect('/owner/bookings');
        }

        $bookingModel = new Booking();
        $booking = $bookingModel->queryOne(
            "SELECT b.id, b.total_hours FROM bookings b JOIN studios s ON s.id = b.studio_id
             WHERE b.id = :id AND s.owner_id = :owner_id AND b.created_by = 'owner' LIMIT 1",
            ['id' => (int)$id, 'owner_id' => Auth::id()]
        );
        if (!$booking) {
            Session::setFlash('error', 'Offline booking not found.');
            $this->redirect('/owner/bookings');
        }

        $hourlyRate = round((float)$hourlyRate, 2);
        $basePrice = round((float)$booking['total_hours'] * $hourlyRate, 2);
        $bookingModel->update((int)$booking['id'], [
            'hourly_rate' => $hourlyRate,
            'base_price' => $basePrice,
            'tax_amount' => 0,
            'final_amount' => $basePrice
        ]);

        Session::setFlash('success', 'Offline booking price updated.');
        $this->redirect('/owner/bookings');
    }

    public function reviews(): void {
        $reviewModel = new Review();
        $reviews = $reviewModel->getOwnerReviews(Auth::id());

        $this->view('owner/reviews', [
            'pageTitle' => 'Customer Reviews',
            'reviews' => $reviews
        ], 'layouts/owner-sidebar');
    }

    public function exportReports(): void {
        $format = $_GET['format'] ?? 'excel';
        $bookingModel = new Booking();
        $bookings = $bookingModel->getOwnerBookings(Auth::id());
        $studioFilter = isset($_GET['studio_id']) ? (int)$_GET['studio_id'] : 0;
        if ($studioFilter) {
            $studio = (new Studio())->find($studioFilter);
            if (!$studio || (int)$studio['owner_id'] !== (int)Auth::id()) { http_response_code(403); exit('Unauthorized studio export'); }
            $bookings = array_values(array_filter($bookings, static fn($booking) => (int)$booking['studio_id'] === $studioFilter));
        }

        $headers = ['Booking Number', 'Studio Name', 'Customer Name', 'Customer Email', 'Date', 'Start Time', 'End Time', 'Hours', 'Final Amount (INR)', 'Status', 'Payment Method'];
        $exportData = [];

        foreach ($bookings as $b) {
            $exportData[] = [
                $b['booking_number'],
                $b['studio_name'],
                $b['customer_name'],
                $b['customer_email'],
                $b['booking_date'],
                $b['start_time'],
                $b['end_time'],
                $b['total_hours'],
                $b['final_amount'],
                strtoupper($b['status']),
                strtoupper($b['payment_method'])
            ];
        }

        if ($format === 'csv') {
            ExportHelper::exportCsv($exportData, $headers, 'StudioHub_Bookings_Report.csv');
        } else {
            ExportHelper::exportExcel($exportData, $headers, 'StudioHub_Bookings_Report.xlsx');
        }
    }

    public function manageFacilities(string $id): void {
        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || (int)$studio['owner_id'] !== (int)Auth::id()) {
            Session::setFlash('error', 'Studio not found.');
            $this->redirect('/owner/studios');
        }
        if (!CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Invalid security token.');
            $this->redirect('/owner/studios');
        }
        $selectedIds = array_map('intval', $_POST['facilities'] ?? []);
        $selectedIds = array_merge($selectedIds, $this->saveCustomFacilities($_POST['custom_facilities'] ?? []));
        $db = \App\Core\Database::getInstance();
        $selectedIds = array_values(array_unique($selectedIds));
        if ($selectedIds) {
            $check = $db->prepare('SELECT COUNT(*) FROM facilities WHERE id IN (' . implode(',', array_fill(0, count($selectedIds), '?')) . ')');
            $check->execute($selectedIds);
            if ((int)$check->fetchColumn() !== count($selectedIds)) { Session::setFlash('error', 'Invalid facility selection.'); $this->redirect('/owner/studios'); }
        }
        $studioModel->syncFacilities($studioId, $selectedIds);
        Session::setFlash('success', 'Studio facilities updated.');
        $this->redirect('/owner/studios');
    }

    private function saveCustomFacilities(mixed $rows): array {
        if (!is_array($rows)) return [];
        $allowedIcons = ['bi-stars', 'bi-snow', 'bi-wifi', 'bi-camera', 'bi-lightbulb', 'bi-people', 'bi-display', 'bi-mic', 'bi-music-note-beamed', 'bi-cup-hot', 'bi-shield-check', 'bi-check-circle'];
        $db = \App\Core\Database::getInstance();
        $savedIds = [];
        $seen = [];
        foreach (array_slice($rows, 0, 40) as $row) {
            if (!is_array($row) || !is_string($row['name'] ?? null)) continue;
            $name = trim($row['name']);
            if ($name === '') continue;
            $name = function_exists('mb_substr') ? mb_substr($name, 0, 80) : substr($name, 0, 80);
            $key = strtolower($name);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $icon = is_string($row['icon'] ?? null) && in_array($row['icon'], $allowedIcons, true) ? $row['icon'] : 'bi-check-circle';
            $find = $db->prepare('SELECT id FROM facilities WHERE LOWER(name) = LOWER(:name) LIMIT 1');
            $find->execute(['name' => $name]);
            $facilityId = (int)$find->fetchColumn();
            if ($facilityId) {
                $update = $db->prepare('UPDATE facilities SET icon = :icon WHERE id = :id');
                $update->execute(['icon' => $icon, 'id' => $facilityId]);
            } else {
                $asciiName = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
                $base = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $asciiName === false ? $name : $asciiName), '_'));
                $code = substr($base !== '' ? $base : 'facility', 0, 28) . '_' . substr(hash('sha256', $key), 0, 10);
                $insert = $db->prepare('INSERT IGNORE INTO facilities (name, code, icon) VALUES (:name, :code, :icon)');
                $insert->execute(['name' => $name, 'code' => $code, 'icon' => $icon]);
                $find->execute(['name' => $name]);
                $facilityId = (int)$find->fetchColumn();
            }
            if ($facilityId) $savedIds[] = $facilityId;
        }
        return array_values(array_unique($savedIds));
    }

    private function normalizeEquipmentInput(mixed $rows): string {
        if (is_string($rows)) return trim($rows);
        if (!is_array($rows)) return '';
        $allowedIcons = ['bi-camera-reels', 'bi-camera', 'bi-mic', 'bi-headphones', 'bi-lightbulb', 'bi-display', 'bi-speaker', 'bi-music-note-beamed', 'bi-sliders', 'bi-pc-display', 'bi-webcam', 'bi-box-seam'];
        $items = [];
        foreach (array_slice($rows, 0, 100) as $row) {
            if (is_string($row)) {
                $name = trim($row);
                $icon = 'bi-camera-reels';
            } elseif (is_array($row)) {
                if (array_key_exists('included', $row) && !filter_var($row['included'], FILTER_VALIDATE_BOOLEAN)) continue;
                $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
                $icon = is_string($row['icon'] ?? null) && in_array($row['icon'], $allowedIcons, true) ? $row['icon'] : 'bi-camera-reels';
            } else {
                continue;
            }
            if ($name === '') continue;
            $name = function_exists('mb_substr') ? mb_substr($name, 0, 120) : substr($name, 0, 120);
            $items[] = ['name' => $name, 'icon' => $icon];
        }
        return $items ? (string)json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    }
}
