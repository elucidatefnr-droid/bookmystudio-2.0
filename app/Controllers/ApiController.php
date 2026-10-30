<?php
/**
 * StudioHub REST API Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\Studio;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Notification;
use App\Helpers\Validator;

class ApiController extends Controller {

    public function login(): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !$userModel->verifyPassword($password, $user['password'])) {
            $this->json(['error' => true, 'message' => 'Invalid email or password.'], 401);
        }

        unset($user['password']);
        $token = bin2hex(random_bytes(32));

        $this->json([
            'error' => false,
            'message' => 'Authentication successful.',
            'user' => $user,
            'api_token' => $token
        ]);
    }

    public function register(): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $validator = new Validator();
        $validator->required('name', $data['name'] ?? '')
                  ->required('email', $data['email'] ?? '')
                  ->email('email', $data['email'] ?? '')
                  ->required('password', $data['password'] ?? '')
                  ->minLen('password', $data['password'] ?? '', 6);

        if (!$validator->passes()) {
            $this->json(['error' => true, 'message' => $validator->getFirstError()], 422);
        }

        $userModel = new User();
        if ($userModel->findByEmail($data['email'])) {
            $this->json(['error' => true, 'message' => 'Email address already registered.'], 422);
        }

        $userId = $userModel->createAccount([
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'password' => $data['password'],
            'phone' => trim($data['phone'] ?? ''),
            'role' => 'user',
            'status' => 'active',
            'is_verified' => 1
        ]);

        $user = $userModel->find($userId);
        unset($user['password']);

        $this->json([
            'error' => false,
            'message' => 'User account created successfully.',
            'user' => $user
        ], 201);
    }

    public function getStudios(): void {
        $studioModel = new Studio();
        $studios = $studioModel->searchStudios($_GET);

        $this->json([
            'error' => false,
            'count' => count($studios),
            'data'  => $studios
        ]);
    }

    public function getStudioDetail(string $id): void {
        $studioId = (int)$id;
        $studioModel = new Studio();
        $studio = $studioModel->getDetails($studioId);

        if (!$studio) {
            $this->json(['error' => true, 'message' => 'Studio not found.'], 404);
        }

        $this->json([
            'error' => false,
            'data'  => $studio
        ]);
    }

    public function getAvailability(string $id): void {
        $studioId = (int)$id;
        $date = $_GET['date'] ?? date('Y-m-d');

        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || empty($studio['is_approved']) || $studio['status'] !== 'active') {
            $this->json(['error' => true, 'message' => 'Studio not found.'], 404);
        }
        $availability = $studioModel->getAvailability($studioId, $date);

        $this->json([
            'error' => false,
            'data'  => $availability
        ]);
    }

    public function getBookingDetail(string $id): void {
        $bookingId = (int)$id;
        $bookingModel = new Booking();
        $booking = $bookingModel->getBookingDetails($bookingId);

        if (!$booking) {
            $this->json(['error' => true, 'message' => 'Booking record not found.'], 404);
        }

        $this->json([
            'error' => false,
            'data'  => $booking
        ]);
    }
}
