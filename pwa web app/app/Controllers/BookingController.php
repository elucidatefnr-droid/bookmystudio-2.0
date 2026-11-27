<?php
/**
 * StudioHub Booking Request Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Studio;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Notification;
use App\Helpers\WhatsAppHelper;

class BookingController extends Controller {

    public function createBooking(): void {
        Auth::requireAuth('/login');
        if (Auth::role() !== 'user') { $this->json(['success' => false, 'message' => 'Only renter accounts can request bookings.'], 403); }

        $studioId  = (int)($_POST['studio_id'] ?? 0);
        $date      = $_POST['booking_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime   = $_POST['end_time'] ?? '';
        $customerPhone = isset($_POST['customer_phone']) && is_string($_POST['customer_phone']) ? trim($_POST['customer_phone']) : '';
        $couponCode = trim($_POST['coupon_code'] ?? '');
        $bookingNote = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : '';
        $bookingNote = function_exists('mb_substr') ? mb_substr($bookingNote, 0, 1000) : substr($bookingNote, 0, 1000);

        if (!$studioId || !$date || !$startTime || !$endTime) {
            $this->json(['success' => false, 'message' => 'Please fill in all booking parameters.'], 400);
        }
        $phoneDigits = preg_replace('/\\D+/', '', $customerPhone);
        if ($customerPhone === '' || !preg_match('/^\\+?[0-9() .-]{7,20}$/', $customerPhone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
            $this->json(['success' => false, 'message' => 'Please enter a valid phone number so the studio can contact you.'], 422);
        }

        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || empty($studio['is_approved']) || $studio['status'] !== 'active') {
            $this->json(['success' => false, 'message' => 'Studio not found.'], 404);
        }
        if ((int)$studio['owner_id'] === (int)Auth::id()) { $this->json(['success' => false, 'message' => 'You cannot book your own studio.'], 403); }
        if (empty($studio['phone']) || WhatsAppHelper::normalizeNumber((string)$studio['phone']) === null) {
            $this->json(['success' => false, 'message' => 'This studio has not added a valid WhatsApp number yet. Please contact the studio owner.'], 422);
        }

        // Calculate total hours
        if (strtotime($date) < strtotime(date('Y-m-d'))) { $this->json(['success' => false, 'message' => 'Booking date must be today or later.'], 400); }
        $t1 = strtotime($startTime);
        $t2 = strtotime($endTime);
        if ($t2 <= $t1) {
            $this->json(['success' => false, 'message' => 'End time must be later than start time.'], 400);
        }
        $hours = round(($t2 - $t1) / 3600, 2);

        // Check slot conflict
        $bookingModel = new Booking();
        $user = Auth::user();
        $existingRequest = $bookingModel->findMatchingPendingRequest((int)Auth::id(), $studioId, $date, $startTime, $endTime);
        if ($existingRequest) {
            $message = $this->buildBookingWhatsAppMessage(
                $existingRequest['booking_number'], $studio, $user, $date, $startTime, $endTime,
                (float)$existingRequest['total_hours'], (float)$existingRequest['final_amount'],
                (string)($existingRequest['notes'] ?? '')
            );
            $this->json([
                'success' => true,
                'message' => 'Your existing booking request is ready. WhatsApp will open with the details; tap Send to contact the studio.',
                'booking_id' => (int)$existingRequest['id'],
                'whatsapp_url' => WhatsAppHelper::createLink((string)$studio['phone'], $message)
            ]);
        }
        if ($bookingModel->checkSlotConflict($studioId, $date, $startTime, $endTime)) {
            $this->json(['success' => false, 'message' => 'Selected time slot is already booked or blocked. Please pick another time.'], 422);
        }

        // Price calculations
        $hourlyRate = (float)$studio['hourly_rate'];
        $basePrice  = round($hours * $hourlyRate, 2);

        // Coupon discount
        $discountAmount = 0.00;
        if ($hourlyRate > 0 && !empty($couponCode)) {
            $couponModel = new Coupon();
            $coupon = $couponModel->validateCoupon($couponCode, $basePrice, $studioId);
            if ($coupon) {
                if ($coupon['discount_type'] === 'percentage') {
                    $discountAmount = round(($basePrice * (float)$coupon['discount_value']) / 100, 2);
                } else {
                    $discountAmount = min($basePrice, (float)$coupon['discount_value']);
                }
            }
        }

        $finalAmount = max(0, $basePrice - $discountAmount);

        $bookingNumber = $bookingModel->generateBookingNumber();

        $booking = [
            'booking_number'  => $bookingNumber,
            'user_id'         => Auth::id(),
            'studio_id'       => $studioId,
            'booking_date'    => $date,
            'start_time'      => $startTime,
            'end_time'        => $endTime,
            'total_hours'     => $hours,
            'hourly_rate'     => $hourlyRate,
            'base_price'      => $basePrice,
            'discount_amount' => $discountAmount,
            'tax_amount'      => 0,
            'final_amount'    => $finalAmount,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'whatsapp',
            'customer_name'   => $user['name'],
            'customer_email'  => $user['email'],
            'customer_phone'  => $customerPhone,
            'notes' => $bookingNote,
            'created_by' => 'user'
        ];

        $studioModel = new Studio();
        $currentStudio = $studioModel->find($studioId);
        if (!$currentStudio || !empty($currentStudio['deleted_at']) || empty($currentStudio['is_approved']) || $currentStudio['status'] !== 'active' || (int)$currentStudio['owner_id'] === (int)Auth::id()) {
            $this->json(['success' => false, 'message' => 'This studio is no longer available for booking.'], 409);
        }

        // Recheck availability immediately before saving. Pending requests reserve the slot
        // while the owner responds, matching the conflict rules used by the studio calendar.
        if ($bookingModel->checkSlotConflict($studioId, $date, $startTime, $endTime)) {
            $this->json(['success' => false, 'message' => 'Selected time slot was just booked or blocked. Please choose another time.'], 422);
        }

        $bookingId = $bookingModel->create($booking);
        $message = $this->buildBookingWhatsAppMessage($bookingNumber, $studio, $user, $date, $startTime, $endTime, $hours, $finalAmount, $bookingNote);
        $whatsAppUrl = WhatsAppHelper::createLink((string)$studio['phone'], $message);

        try {
            Notification::createNotification((int)Auth::id(), "Booking Request #{$bookingNumber}", "Your request for {$studio['name']} is pending studio confirmation. Send the WhatsApp message to contact the owner.", "/user/bookings", "info");
            Notification::createNotification((int)$studio['owner_id'], "New Booking Request", "Booking request #{$bookingNumber} for {$studio['name']} is awaiting your response.", "/owner/bookings", "info");
        } catch (\Throwable $notificationError) {
            error_log('[Booking] Notification delivery failed for booking #' . (int)$bookingId . '.');
        }

        $this->json([
            'success' => true,
            'message' => 'Booking request saved. WhatsApp will open with the details; tap Send to contact the studio.',
            'booking_id' => $bookingId,
            'whatsapp_url' => $whatsAppUrl
        ]);
    }

    private function buildBookingWhatsAppMessage(string $bookingNumber, array $studio, array $user, string $date, string $startTime, string $endTime, float $hours, float $amount, string $note): string {
        $messageLines = [
            'Hello! I would like to request this studio booking.',
            'Booking: ' . $bookingNumber,
            'Studio: ' . $studio['name'],
            'Listed on BookMyStudio: ' . rtrim(APP_URL, '/') . '/studios/' . rawurlencode((string)($studio['slug'] ?? $studio['id'])),
            'Name: ' . ($user['name'] ?? 'Customer'),
            'Email: ' . ($user['email'] ?? ''),
            'Phone: ' . (!empty($user['phone']) ? $user['phone'] : 'Not provided'),
            'Date: ' . $date,
            'Time: ' . $startTime . ' - ' . $endTime,
            'Duration: ' . $hours . ' hours',
            $amount > 0 ? 'Estimated total: INR ' . number_format($amount, 2) : 'Price: To be quoted by the studio',
            $note !== '' ? 'Note: ' . $note : null,
            'Please confirm availability and payment details.'
        ];

        return implode("\n", array_filter($messageLines, static fn($line) => $line !== null));
    }

    public function userBookings(?string $category = null): void {
        Auth::requireAuth('/login');
        if (Auth::role() === 'owner') { $this->redirect('/owner/dashboard'); }
        if (Auth::role() === 'admin') { $this->redirect('/admin/dashboard'); }
        $bookingModel = new Booking();
        $bookings = $bookingModel->getUserBookings(Auth::id());
        $validCategories = ['pending', 'cancelled', 'booked'];
        if (!in_array($category, $validCategories, true)) $category = null;

        $this->view('user/bookings', [
            'pageTitle' => 'My Bookings',
            'bookings' => $bookings,
            'activeCategory' => $category
        ]);
    }

    public function downloadInvoice(string $id): void {
        Auth::requireAuth('/login');
        $bookingId = (int)$id;
        $bookingModel = new Booking();
        $booking = $bookingModel->getBookingDetails($bookingId);

        if (!$booking || ($booking['user_id'] != Auth::id() && Auth::role() !== 'admin' && (Auth::role() !== 'owner' || (int)$booking['owner_id'] !== (int)Auth::id()))) {
            Session::setFlash('error', 'Unauthorized access to invoice.');
            $this->redirect(Auth::role() === 'owner' ? '/owner/bookings' : '/user/bookings');
        }

        // Renters can print an invoice once the studio has accepted the request.
        // Admins and the owning studio retain access for support and management.
        if (Auth::role() === 'user' && !in_array($booking['status'], ['confirmed', 'completed', 'cancelled'], true)) {
            Session::setFlash('error', $booking['status'] === 'pending'
                ? 'Your invoice will be available after the studio owner confirms this booking.'
                : 'An invoice is not available for this booking.');
            $this->redirect('/user/bookings');
        }

        $this->view('user/invoice', [
            'pageTitle' => 'Booking Invoice - ' . $booking['booking_number'],
            'booking' => $booking
        ], 'layouts/plain');
    }

    public function cancelBooking(string $id): void {
        Auth::requireAuth('/login');
        if (Auth::role() !== 'user' && Auth::role() !== 'admin') { $this->redirect(Auth::role() === 'owner' ? '/owner/dashboard' : '/admin/dashboard'); }
        $bookingId = (int)$id;
        $bookingModel = new Booking();
        $booking = $bookingModel->find($bookingId);

        if (!$booking || ($booking['user_id'] != Auth::id() && Auth::role() !== 'admin') || ($booking['user_id'] == Auth::id() && $booking['status'] !== 'pending')) {
            Session::setFlash('error', 'Unauthorized action.');
            $this->redirect(Auth::role() === 'admin' ? '/admin/bookings' : '/user/bookings');
        }
        if (Auth::role() !== 'admin' && $booking['status'] !== 'pending') { Session::setFlash('error', 'Only pending bookings can be cancelled.'); $this->redirect('/user/bookings'); }
        $bookingModel->update($bookingId, [
            'status' => 'cancelled'
        ]);

        if (Auth::role() === 'user') Notification::createNotification(Auth::id(), "Booking Cancelled", "Booking #{$booking['booking_number']} has been cancelled.", "/user/bookings", "warning");
        Session::setFlash('success', 'Booking request cancelled.');
        $this->redirect(Auth::role() === 'admin' ? '/admin/bookings' : '/user/bookings');
    }
}
