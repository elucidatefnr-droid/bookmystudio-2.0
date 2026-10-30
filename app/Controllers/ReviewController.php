<?php
/**
 * StudioHub Reviews Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Review;

class ReviewController extends Controller {

    public function store(): void {
        Auth::requireAuth('/login');

        $studioId  = (int)($_POST['studio_id'] ?? 0);
        $bookingId = !empty($_POST['booking_id']) ? (int)$_POST['booking_id'] : null;
        $ratingInput = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $rating = $ratingInput === false ? 0 : (int)$ratingInput;
        $comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
        $reviewModel = new Review();
        $eligibleBooking = $studioId ? $reviewModel->canUserReview(Auth::id(), $studioId) : null;

        if (!$studioId || $rating < 1 || $rating > 5 || $comment === '' || strlen($comment) > 1000 || !$eligibleBooking || ($bookingId !== null && (int)$eligibleBooking['id'] !== $bookingId)) {
            Session::setFlash('error', 'Choose a rating from 1 to 5 stars and write a comment after completing a booking.');
            $this->redirect("/studios/{$studioId}");
        }

        $bookingId = (int)$eligibleBooking['id'];

        $reviewModel->create([
            'studio_id'  => $studioId,
            'user_id'    => Auth::id(),
            'booking_id' => $bookingId,
            'rating'     => $rating,
            'comment'    => htmlspecialchars($comment, ENT_QUOTES, 'UTF-8'),
            'status'     => 'approved'
        ]);

        Session::setFlash('success', 'Thank you! Your review has been published.');
        $this->redirect("/studios/{$studioId}");
    }

    public function reply(): void {
        Auth::requireRole(['owner', 'admin'], '/login');

        $reviewId = (int)($_POST['review_id'] ?? 0);
        $reply    = trim($_POST['owner_reply'] ?? '');

        if (!$reviewId || empty($reply)) {
            Session::setFlash('error', 'Reply content cannot be empty.');
            $this->redirect('/owner/reviews');
        }

        $reviewModel = new Review();
        $reviewModel->update($reviewId, [
            'owner_reply'    => htmlspecialchars($reply, ENT_QUOTES, 'UTF-8'),
            'owner_reply_at' => date('Y-m-d H:i:s')
        ]);

        Session::setFlash('success', 'Response posted successfully.');
        $this->redirect('/owner/reviews');
    }
}
