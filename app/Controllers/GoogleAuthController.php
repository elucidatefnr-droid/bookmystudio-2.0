<?php
/** Google OAuth sign-in endpoints. */

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use RuntimeException;
use Throwable;

class GoogleAuthController extends Controller {
    public function redirectToGoogle(): void {
        if (Auth::check()) {
            $this->redirectForRole(Auth::role());
        }

        try {
            $client = $this->client();
            $state = bin2hex(random_bytes(32));
            Session::set('google_oauth_state', $state);
            $requestedRole = (string)($_GET['role'] ?? 'user');
            Session::set('google_signup_role', in_array($requestedRole, ['user', 'owner'], true) ? $requestedRole : 'user');
            $client->setState($state);
            header('Location: ' . $client->createAuthUrl(), true, 302);
            exit;
        } catch (Throwable $error) {
            error_log('[Google OAuth] Could not start authorization (' . get_class($error) . ').');
            Session::setFlash('error', 'Google sign-in is not available right now. Please use email and password.');
            $this->redirect('/login');
        }
    }

    public function callback(): void {
        $expectedState = Session::get('google_oauth_state');
        $receivedState = (string)($_GET['state'] ?? '');
        $signupRole = (string)Session::get('google_signup_role', 'user');
        Session::remove('google_oauth_state');
        Session::remove('google_signup_role');

        if (!is_string($expectedState) || $expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
            Session::setFlash('error', 'Google sign-in could not be verified. Please try again.');
            $this->redirect('/login');
        }

        if (isset($_GET['error'])) {
            Session::setFlash('error', ($_GET['error'] ?? '') === 'access_denied'
                ? 'Google sign-in was cancelled.'
                : 'Google could not complete sign-in. Please try again.');
            $this->redirect('/login');
        }

        $authorizationCode = (string)($_GET['code'] ?? '');
        if ($authorizationCode === '') {
            Session::setFlash('error', 'Google did not return an authorization code. Please try again.');
            $this->redirect('/login');
        }

        try {
            $client = $this->client();
            $token = $client->fetchAccessTokenWithAuthCode($authorizationCode);
            if (!is_array($token) || isset($token['error']) || empty($token['id_token'])) {
                throw new RuntimeException('Google returned no valid identity token.');
            }

            // verifyIdToken checks the token signature, audience, issuer and expiry.
            $identity = $client->verifyIdToken($token['id_token']);
            if (!is_array($identity)) {
                throw new RuntimeException('Google identity token validation failed.');
            }

            $googleId = trim((string)($identity['sub'] ?? ''));
            $email = strtolower(trim((string)($identity['email'] ?? '')));
            $name = trim((string)($identity['name'] ?? ''));
            $emailVerified = filter_var($identity['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($googleId === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !$emailVerified) {
                throw new RuntimeException('Google did not provide a verified email and profile.');
            }

            $picture = $this->httpsPicture($identity['picture'] ?? null);
            $users = new User();
            $user = $users->findByGoogleId($googleId);

            if (!$user) {
                $user = $users->findByEmail($email);
                if ($user) {
                    // Link only on an exact, Google-verified email match.
                    $users->linkGoogleAccount((int)$user['id'], $googleId, $picture);
                    $user = $users->find((int)$user['id']);
                } else {
                    $role = in_array($signupRole, ['user', 'owner'], true) ? $signupRole : 'user';
                    $id = $users->createGoogleAccount($googleId, $name, $email, $picture, $role);
                    $user = $users->find($id);
                }
            } else {
                $users->recordGoogleLogin((int)$user['id'], $name, $picture);
                $user = $users->find((int)$user['id']);
            }

            if (!$user) {
                throw new RuntimeException('The account could not be loaded after sign-in.');
            }
            if ($user['status'] === 'suspended') {
                Session::setFlash('error', 'This account is suspended. Please contact support.');
                $this->redirect('/login');
            }
            if ($user['role'] === 'owner' && $user['status'] === 'pending') {
                // Verified Google identity replaces the former owner approval gate.
                $users->update((int)$user['id'], ['status' => 'active']);
                $user['status'] = 'active';
            }

            Session::remove('pending_otp_login');
            Session::remove('google_signup_role');
            Auth::login($user);
            Session::setFlash('success', 'Signed in with Google. Welcome, ' . $user['name'] . '!');
            if ($user['role'] === 'user') {
                $this->redirect($this->consumeLoginReturnPath());
            }
            $this->redirectForRole($user['role']);
        } catch (Throwable $error) {
            // Do not log authorization codes, tokens, client secrets or response bodies.
            error_log('[Google OAuth] Sign-in callback failed (' . get_class($error) . ').');
            Session::setFlash('error', 'Google sign-in could not be completed. Please try again or use email and password.');
            $this->redirect('/login');
        }
    }

    private function client(): \Google\Client {
        if (!class_exists(\Google\Client::class)) {
            throw new RuntimeException('Install the Google API Client with Composer.');
        }
        if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '' || GOOGLE_REDIRECT_URI === '') {
            throw new RuntimeException('Google OAuth credentials are not configured.');
        }

        $client = new \Google\Client();
        $client->setClientId(GOOGLE_CLIENT_ID);
        $client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $client->setRedirectUri(GOOGLE_REDIRECT_URI);
        $client->setScopes(['openid', 'email', 'profile']);
        $client->setPrompt('select_account');
        return $client;
    }

    private function httpsPicture(mixed $picture): ?string {
        if (!is_string($picture) || $picture === '') return null;
        $parts = parse_url($picture);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) return null;
        $host = strtolower(rtrim($parts['host'], '.'));
        return ($host === 'accounts.google.com' || $host === 'googleusercontent.com' || str_ends_with($host, '.googleusercontent.com'))
            ? $picture : null;
    }

    private function redirectForRole(?string $role): void {
        if ($role === 'admin') $this->redirect('/admin/dashboard');
        if ($role === 'owner') {
            $studios = (new \App\Models\Studio())->getByOwner((int)\App\Core\Auth::id());
            $this->redirect($studios ? '/owner/dashboard' : '/owner/studios/setup');
        }
        $this->redirect('/user/dashboard');
    }

    private function consumeLoginReturnPath(): string {
        $destination = Session::get('auth_return_to') ?: Session::get('last_guest_page');
        Session::remove('auth_return_to');
        Session::remove('last_guest_page');

        if (!is_string($destination) || $destination === '' || !str_starts_with($destination, '/')
            || str_starts_with($destination, '//')) {
            return '/';
        }
        $path = parse_url($destination, PHP_URL_PATH) ?: '/';
        if (preg_match('#^/(login|login/otp|register|forgot-password|auth)(/|$)#', $path)) {
            return '/';
        }
        $basePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
        if ($basePath !== '/' && str_starts_with($destination, $basePath . '/')) {
            $destination = substr($destination, strlen($basePath));
        }
        return $destination;
    }
}
