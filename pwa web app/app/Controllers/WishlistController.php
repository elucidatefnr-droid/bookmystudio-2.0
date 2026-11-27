<?php
/**
 * StudioHub Wishlist Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Wishlist;
use App\Models\Studio;

class WishlistController extends Controller {

    public function index(): void {
        if (!Auth::check()) {
            $this->redirect('/login?redirect=' . rawurlencode('/user/favorites'));
        }

        $wishlistModel = new Wishlist();
        $this->view('user/favorites', [
            'pageTitle' => 'Favorite Studios | BookMyStudio',
            'wishlists' => $wishlistModel->getUserWishlist(Auth::id())
        ]);
    }

    public function toggle(): void {
        if (!Auth::check()) {
            $this->json(['success' => false, 'message' => 'Please log in to save studios to wishlist.'], 401);
        }

        $studioId = (int)($_POST['studio_id'] ?? 0);
        if (!$studioId) {
            $this->json(['success' => false, 'message' => 'Invalid studio ID.'], 400);
        }

        $studio = (new Studio())->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || empty($studio['is_approved']) || $studio['status'] !== 'active') {
            $this->json(['success' => false, 'message' => 'Studio is not available.'], 404);
        }

        $wishlistModel = new Wishlist();
        $isSaved = $wishlistModel->toggle(Auth::id(), $studioId);

        $this->json([
            'success' => true,
            'is_wishlisted' => $wishlistModel->isWishlisted(Auth::id(), $studioId),
            'message' => 'Wishlist updated successfully.'
        ]);
    }
}
