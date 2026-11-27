<?php
/**
 * StudioHub User Model
 */

namespace App\Models;

use App\Core\Model;

class User extends Model {
    protected string $table = 'users';

    public function findByEmail(string $email): ?array {
        return $this->findWhere('email', $email);
    }

    public function findByGoogleId(string $googleId): ?array {
        return $this->findWhere('google_id', $googleId);
    }

    public function createGoogleAccount(string $googleId, string $name, string $email, ?string $profilePicture, string $role = 'user'): int {
        $randomPassword = bin2hex(random_bytes(32));
        return $this->createAccount([
            'google_id' => $googleId,
            'name' => $name,
            'email' => $email,
            'profile_picture' => $profilePicture,
            'password' => $randomPassword,
            'role' => $role,
            'status' => 'active',
            'is_verified' => 1,
            'last_login' => date('Y-m-d H:i:s'),
        ]);
    }

    public function linkGoogleAccount(int $userId, string $googleId, ?string $profilePicture): bool {
        return $this->update($userId, [
            'google_id' => $googleId,
            'profile_picture' => $profilePicture,
            'is_verified' => 1,
            'email_verification_token' => null,
            'last_login' => date('Y-m-d H:i:s'),
        ]);
    }

    public function recordGoogleLogin(int $userId, string $name, ?string $profilePicture): bool {
        return $this->update($userId, [
            'name' => $name,
            'profile_picture' => $profilePicture,
            'last_login' => date('Y-m-d H:i:s'),
        ]);
    }

    public function createAccount(array $data): int {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return $this->create($data);
    }

    public function verifyPassword(string $inputPassword, string $hash): bool {
        return password_verify($inputPassword, $hash);
    }

    public function getPendingOwners(): array {
        return $this->query("SELECT * FROM `users` WHERE `role` = 'owner' AND `status` = 'pending' ORDER BY `created_at` DESC");
    }

    public function getAllOwners(): array {
        return $this->query("SELECT u.*, COUNT(s.id) AS total_studios FROM `users` u LEFT JOIN `studios` s ON u.id = s.owner_id AND s.deleted_at IS NULL WHERE u.role = 'owner' GROUP BY u.id ORDER BY u.created_at DESC");
    }

    public function getAllUsers(): array {
        return $this->query("SELECT u.*, COUNT(b.id) AS total_bookings FROM `users` u LEFT JOIN `bookings` b ON u.id = b.user_id WHERE u.role = 'user' GROUP BY u.id ORDER BY u.created_at DESC");
    }
}
