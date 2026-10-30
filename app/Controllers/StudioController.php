<?php
/**
 * StudioHub Studio Discovery & Detail Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Studio;
use App\Models\Review;
use App\Models\Wishlist;
use App\Core\Model;

class StudioController extends Controller {

    /** Return one page of listings while fetching one extra row to detect Next. */
    private function searchStudiosPage(Studio $studioModel, array $filters): array {
        $pageValue = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $pageValue === false ? 1 : max(1, min(1001, (int)$pageValue));
        $rows = $studioModel->searchStudios($filters, 11, ($page - 1) * 10);
        $hasNextPage = count($rows) > 10 && $page < 1001;
        return [array_slice($rows, 0, 10), $page, $hasNextPage];
    }

    public function index(): void {
        $studioModel = new Studio();
        $filters = [
            'q'          => trim($_GET['q'] ?? ''),
            'category'   => trim($_GET['category'] ?? ''),
            'city'       => trim($_GET['city'] ?? ''),
            'state'      => trim($_GET['state'] ?? ''),
            'pincode'    => trim($_GET['pincode'] ?? ''),
            'min_price'  => $_GET['min_price'] ?? '',
            'max_price'  => $_GET['max_price'] ?? '',
            'min_rating' => $_GET['min_rating'] ?? '',
            'sort'       => $_GET['sort'] ?? 'newest',
            'facilities' => $_GET['facilities'] ?? [],
            'date'       => is_string($_GET['date'] ?? null) ? $_GET['date'] : ''
        ];

        [$studios, $currentPage, $hasNextPage] = $this->searchStudiosPage($studioModel, $filters);
        $wishlistedStudioIds = Auth::check() && Auth::role() === 'user'
            ? (new Wishlist())->getUserWishlistStudioIds(Auth::id())
            : [];

        // Fetch categories list
        $categories = (new \App\Models\StudioCategory())->getNames();

        $this->view('studios/index', [
            'pageTitle' => 'Studios for Rent Near You | BookMyStudio',
            'metaDescription' => 'Find and book podcast, recording, photography, video and teaching studios by the hour. Compare real studio listings, amenities and prices on BookMyStudio.',
            'canonicalUrl' => rtrim(APP_URL, '/') . '/studios',
            'robots' => (trim($filters['q']) !== '' || trim($filters['category']) !== '' || trim($filters['city']) !== '' || trim($filters['state']) !== '' || trim($filters['pincode']) !== '' || $filters['min_price'] !== '' || $filters['max_price'] !== '' || $filters['min_rating'] !== '' || !empty($filters['facilities'])) ? 'noindex,follow' : 'index,follow',
            'studios' => $studios,
            'currentPage' => $currentPage,
            'hasNextPage' => $hasNextPage,
            'paginationBase' => rtrim(APP_URL, '/') . '/studios',
            'listingCities' => $studioModel->getPublicListingCities(),
            'wishlistedStudioIds' => $wishlistedStudioIds,
            'filters' => $filters,
            'categories' => $categories
        ]);
    }

    public function detail(string $id): void {
        $studioModel = new Studio();
        if (!ctype_digit($id)) {
            $requestedCity = strtolower(trim($id));
            foreach ($studioModel->getPublicListingCities() as $listingCity) {
                $listingCitySlug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $listingCity['city']), '-'));
                if ($listingCitySlug === $requestedCity) {
                    $this->city($id);
                    return;
                }
            }
        }
        $studio = ctype_digit($id) ? $studioModel->getDetails((int)$id) : $studioModel->getPublicBySlug($id);

        if ($studio && ctype_digit($id) && !empty($studio['slug'])) {
            // Numeric detail URLs remain valid for databases where the
            // optional SEO slug migration has not been applied.
            $dateQuery = is_string($_GET['date'] ?? null) ? '?date=' . rawurlencode($_GET['date']) : '';
            $this->redirect('/studios/' . rawurlencode((string)$studio['slug']) . $dateQuery);
        }
        $studioId = (int)($studio['id'] ?? 0);

        if (!$studio || $studio['is_approved'] == 0 || $studio['status'] !== 'active') {
            $this->notFound();
            return;
        }

        $reviewModel = new Review();
        $reviews = $reviewModel->getStudioReviews($studioId);

        $isWishlisted = false;
        $canReview = null;
        if (Auth::check()) {
            $wishlistModel = new Wishlist();
            $isWishlisted = $wishlistModel->isWishlisted(Auth::id(), $studioId);
            $canReview = $reviewModel->canUserReview(Auth::id(), $studioId);
        }

        $this->view('studios/detail', [
            'pageTitle' => $studio['name'] . ' | ' . ($studio['category'] ?? 'Studio') . ' for Rent in ' . ($studio['city'] ?? 'India') . ' | BookMyStudio',
            'metaDescription' => mb_substr(trim(strip_tags((string)($studio['description'] ?? 'Book this studio by the hour on BookMyStudio.'))), 0, 155),
            'canonicalUrl' => rtrim(APP_URL, '/') . '/studios/' . rawurlencode((string)($studio['slug'] ?? $studio['id'])),
            'robots' => 'index,follow',
            'schemaData' => ['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $studio['name'], 'description' => $studio['description'] ?? '', 'url' => rtrim(APP_URL, '/') . '/studios/' . rawurlencode((string)($studio['slug'] ?? $studio['id'])), 'image' => array_values(array_filter(array_column($studio['images'] ?? [], 'image_url'))), 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $studio['address'] ?? '', 'addressLocality' => $studio['city'] ?? '', 'addressRegion' => $studio['state'] ?? '', 'postalCode' => $studio['pincode'] ?? '', 'addressCountry' => 'IN'], 'priceRange' => (float)($studio['hourly_rate'] ?? 0) > 0 ? '₹' . $studio['hourly_rate'] . '/hour' : 'Price on request'],
            'studio' => $studio,
            'reviews' => $reviews,
            'isWishlisted' => $isWishlisted,
            'canReview' => $canReview
        ]);
    }

    public function city(string $citySlug): void {
        $studioModel = new Studio();
        $city = null;
        foreach ($studioModel->getPublicListingCities() as $listingCity) {
            $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$listingCity['city']), '-'));
            if ($slug === strtolower($citySlug)) { $city = (string)$listingCity['city']; break; }
        }
        if ($city === null) { $this->notFound(); return; }
        [$studios, $currentPage, $hasNextPage] = $this->searchStudiosPage($studioModel, ['city' => $city, 'sort' => 'rating_desc']);
        if (!$studios && $currentPage === 1) { $this->notFound(); return; }
        $wishlistedStudioIds = Auth::check() && Auth::role() === 'user' ? (new Wishlist())->getUserWishlistStudioIds(Auth::id()) : [];
        $this->view('studios/index', ['pageTitle' => 'Studios for Rent in ' . $city . ' | BookMyStudio', 'metaDescription' => 'Find and book podcast, recording, photography, video and teaching studios in ' . $city . '. Compare equipment, prices and available spaces on BookMyStudio.', 'canonicalUrl' => rtrim(APP_URL, '/') . '/studios/' . rawurlencode($citySlug), 'robots' => 'index,follow', 'studios' => $studios, 'currentPage' => $currentPage, 'hasNextPage' => $hasNextPage, 'paginationBase' => rtrim(APP_URL, '/') . '/studios/' . rawurlencode($citySlug), 'listingCities' => $studioModel->getPublicListingCities(), 'wishlistedStudioIds' => $wishlistedStudioIds, 'filters' => ['q'=>'','category'=>'','city'=>$city,'state'=>'','pincode'=>'','min_price'=>'','max_price'=>'','min_rating'=>'','sort'=>'rating_desc','facilities'=>[]], 'facilities' => [], 'categories' => (new \App\Models\StudioCategory())->getNames(), 'seoIntro' => 'Browse available studio spaces in ' . $city . '. Compare real listings, hourly rates, equipment and locations before booking.']);
    }

    public function cityCategory(string $firstSlug, string $secondSlug): void {
        $categoryNames = ['podcast'=>'Podcast Studios','recording'=>'Recording Studios','photography'=>'Photography Studios','video'=>'Videography Studios','videography'=>'Videography Studios','music'=>'Music Studios','content'=>'Content Creator Studios','teaching'=>'Teaching Studios','rehearsal'=>'Rehearsal Studios'];
        // Accept category-first SEO paths such as /studios/photography/jaipur,
        // while preserving existing /studios/jaipur/photography links.
        if (isset($categoryNames[$firstSlug])) {
            $categorySlug = $firstSlug;
            $citySlug = $secondSlug;
        } else {
            $citySlug = $firstSlug;
            $categorySlug = $secondSlug;
        }
        if (!isset($categoryNames[$categorySlug])) { $this->notFound(); return; }
        $studioModel = new Studio();
        $city = null;
        foreach ($studioModel->getPublicListingCities() as $listingCity) {
            $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$listingCity['city']), '-'));
            if ($slug === strtolower($citySlug)) { $city = (string)$listingCity['city']; break; }
        }
        if ($city === null) { $this->notFound(); return; }
        $category = $categoryNames[$categorySlug];
        [$studios, $currentPage, $hasNextPage] = $this->searchStudiosPage($studioModel, ['city'=>$city,'category'=>$category,'sort'=>'rating_desc']);
        if (!$studios && $currentPage === 1) { $this->notFound(); return; }
        $wishlistedStudioIds = Auth::check() && Auth::role() === 'user' ? (new Wishlist())->getUserWishlistStudioIds(Auth::id()) : [];
        $canonicalSegments = [$categorySlug, $citySlug];
        $canonicalPath = implode('/', array_map('rawurlencode', $canonicalSegments));
        $this->view('studios/index', ['pageTitle' => $category . ' for Rent in ' . $city . ' | BookMyStudio', 'metaDescription' => 'Compare ' . strtolower($category) . ' in ' . $city . ' by equipment, amenities and hourly price. Browse available listings and book on BookMyStudio.', 'canonicalUrl' => rtrim(APP_URL, '/') . '/studios/' . $canonicalPath, 'robots' => 'index,follow', 'studios'=>$studios, 'currentPage'=>$currentPage, 'hasNextPage'=>$hasNextPage, 'paginationBase'=>rtrim(APP_URL, '/') . '/studios/' . $canonicalPath, 'listingCities' => $studioModel->getPublicListingCities(), 'wishlistedStudioIds'=>$wishlistedStudioIds, 'filters'=>['q'=>'','category'=>$category,'city'=>$city,'state'=>'','pincode'=>'','min_price'=>'','max_price'=>'','min_rating'=>'','sort'=>'rating_desc','facilities'=>[]], 'facilities'=>[], 'categories'=>(new \App\Models\StudioCategory())->getNames(), 'seoIntro'=>'Explore ' . strtolower($category) . ' available to rent in ' . $city . '. Compare real studio spaces, facilities and hourly rates.']);
    }

    public function nearbyPage(): void {
        $this->view('studios/nearby', [
            'pageTitle' => 'Studios Near Me | Find Nearby Studios | BookMyStudio',
            'metaDescription' => 'Find active studios near your location. Compare studio categories, ratings and hourly rates on BookMyStudio.',
            'canonicalUrl' => rtrim(APP_URL, '/') . '/studios-near-me',
            'robots' => 'index,follow',
            'listingCities' => (new Studio())->getPublicListingCities(),
            'categories' => (new \App\Models\StudioCategory())->getNames()
        ]);
    }

    public function resolveMapLocation(): void {
        header('Cache-Control: no-store, private');
        if (!Auth::check() || !in_array(Auth::role(), ['admin', 'owner'], true)) {
            $this->json(['success' => false, 'message' => 'Sign in as an owner or administrator to verify a studio pin.'], 403);
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || !\App\Core\CSRF::validateToken($token)) {
            $this->json(['success' => false, 'message' => 'Your form session expired. Refresh the page and try again.'], 403);
        }
        $body = (string)file_get_contents('php://input', false, null, 0, 4097);
        if (strlen($body) > 4096) $this->json(['success' => false, 'message' => 'Map link is too long.'], 413);
        $input = json_decode($body, true);
        $url = is_array($input) && is_string($input['url'] ?? null) ? trim($input['url']) : '';
        if (!\App\Helpers\GoogleMapsLocationHelper::isGoogleMapsUrl($url)) {
            $this->json(['success' => false, 'message' => 'Use a Google Maps, Apple Maps, Bing Maps or OpenStreetMap pin link.'], 422);
        }
        if (!\App\Helpers\RateLimiter::checkAtomic('map_pin_' . Auth::id(), 10, 60)) {
            header('Retry-After: 60');
            $this->json(['success' => false, 'message' => 'Please wait a minute before checking more map links.'], 429);
        }
        $coordinates = \App\Helpers\GoogleMapsLocationHelper::resolveCoordinates($url);
        if ($coordinates === null) {
            $this->json(['success' => false, 'message' => 'This link did not provide a precise pin. Share the exact studio pin, or enter its latitude and longitude below.'], 422);
        }
        $this->json(['success' => true, 'coordinates' => $coordinates]);
    }

    public function nearbyJson(): void {
        header('Cache-Control: no-store, private');
        $remoteAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rateKey = 'nearby_search_' . hash('sha256', $remoteAddress);
        if (!\App\Helpers\RateLimiter::checkAtomic($rateKey, 60, 60)) {
            header('Retry-After: 60');
            $this->json(['success' => false, 'message' => 'Too many nearby searches. Please wait a minute and try again.'], 429);
        }
        $body = (string)file_get_contents('php://input', false, null, 0, 4097);
        if (strlen($body) > 4096) $this->json(['success' => false, 'message' => 'Search request is too large.'], 413);
        $input = json_decode($body, true);
        if (!is_array($input)) $this->json(['success' => false, 'message' => 'Please try the nearby search again.'], 400);

        foreach (['latitude' => [-90, 90], 'longitude' => [-180, 180]] as $field => [$min, $max]) {
            $value = $input[$field] ?? null;
            if ((!is_string($value) && !is_int($value) && !is_float($value)) || !is_numeric($value) || !is_finite((float)$value) || (float)$value < $min || (float)$value > $max) {
                $this->json(['success' => false, 'message' => 'We could not validate your location. Please try again or search by city.'], 422);
            }
        }

        $allowedRadii = [5, 10, 25, 50];
        $radiusInput = filter_var($input['radius'] ?? 25, FILTER_VALIDATE_INT);
        if ($radiusInput === false || !in_array((int)$radiusInput, $allowedRadii, true)) $radiusInput = 25;
        $allowedSorts = ['recommended', 'nearest', 'rating_desc', 'price_asc', 'price_desc'];
        $sort = is_string($input['sort'] ?? null) && in_array($input['sort'], $allowedSorts, true) ? $input['sort'] : 'recommended';
        $category = is_string($input['category'] ?? null) ? trim($input['category']) : '';
        $categories = (new \App\Models\StudioCategory())->getNames();
        if ($category !== '' && !in_array($category, $categories, true)) $category = '';
        $city = is_string($input['city'] ?? null) ? trim($input['city']) : '';
        if (strlen($city) > 120) $city = '';
        $query = is_string($input['q'] ?? null) ? trim($input['q']) : '';
        if (strlen($query) > 120) $query = '';
        $page = filter_var($input['page'] ?? 0, FILTER_VALIDATE_INT);
        $page = $page === false ? 0 : max(0, min(1000, (int)$page));

        $nearbyFilters = [];
        foreach (['min_price', 'max_price'] as $field) {
            $value = $input[$field] ?? null;
            if ((is_string($value) || is_int($value) || is_float($value)) && is_numeric($value) && is_finite((float)$value) && (float)$value >= 0) {
                $nearbyFilters[$field] = min((float)$value, 10000000);
            }
        }
        if (isset($nearbyFilters['min_price'], $nearbyFilters['max_price']) && $nearbyFilters['min_price'] > $nearbyFilters['max_price']) {
            unset($nearbyFilters['min_price'], $nearbyFilters['max_price']);
        }
        $ratingInput = $input['min_rating'] ?? null;
        if ((is_string($ratingInput) || is_int($ratingInput) || is_float($ratingInput)) && is_numeric($ratingInput) && (float)$ratingInput >= 1 && (float)$ratingInput <= 5) {
            $nearbyFilters['min_rating'] = (float)$ratingInput;
        }
        if (is_array($input['facilities'] ?? null)) {
            $nearbyFilters['facilities'] = array_values(array_unique(array_filter(array_map(static fn($value): int => filter_var($value, FILTER_VALIDATE_INT) ?: 0, array_slice($input['facilities'], 0, 30)), static fn(int $id): bool => $id > 0)));
        }

        $nearby = (new Studio())->searchNearby((float)$input['latitude'], (float)$input['longitude'], (int)$radiusInput, $sort, $category, $city, $page * 12, 12, $query, $nearbyFilters);
        $wishlistedIds = Auth::check() && Auth::role() === 'user'
            ? (new Wishlist())->getUserWishlistStudioIds(Auth::id())
            : [];
        foreach ($nearby['studios'] as &$studio) {
            $studio['is_wishlisted'] = in_array((int)$studio['id'], $wishlistedIds, true);
            $studio['distance_km'] = round((float)$studio['distance_km'], 1);
        }
        unset($studio);

        $this->json([
            'success' => true,
            'studios' => $nearby['studios'],
            'has_more' => $nearby['has_more'] && $page < 1000,
            'page' => $page,
            'radius' => (int)$radiusInput
        ]);
    }

    /** Public, read-only marker data for the currently filtered map viewport. */
    public function mapJson(): void {
        $mapInput = $_GET;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            header('Cache-Control: no-store, private');
            $body = (string)file_get_contents('php://input', false, null, 0, 8193);
            if (strlen($body) > 8192) $this->json(['success' => false, 'message' => 'Map search request is too large.'], 413);
            $postInput = json_decode($body, true);
            if (!is_array($postInput)) $this->json(['success' => false, 'message' => 'Map search request is invalid.'], 400);
            $mapInput = $postInput;
        } else {
            header('Cache-Control: public, max-age=30, stale-while-revalidate=60');
        }
        $mapRateKey = 'studio_map_' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        if (!\App\Helpers\RateLimiter::checkAtomic($mapRateKey, 120, 60)) {
            header('Cache-Control: no-store, private');
            header('Retry-After: 60');
            $this->json(['success' => false, 'message' => 'Please wait before refreshing the studio map again.'], 429);
        }
        $filters = [
            'q' => is_string($mapInput['q'] ?? null) ? trim($mapInput['q']) : '',
            'category' => is_string($mapInput['category'] ?? null) ? trim($mapInput['category']) : '',
            'city' => is_string($mapInput['city'] ?? null) ? trim($mapInput['city']) : '',
            'state' => is_string($mapInput['state'] ?? null) ? trim($mapInput['state']) : '',
            'pincode' => is_string($mapInput['pincode'] ?? null) ? trim($mapInput['pincode']) : '',
            'sort' => is_string($mapInput['sort'] ?? null) ? $mapInput['sort'] : 'newest',
        ];
        foreach (['q', 'category', 'city', 'state', 'pincode'] as $key) {
            if (strlen($filters[$key]) > 120) $filters[$key] = '';
        }
        foreach (['min_price', 'max_price'] as $key) {
            $value = $mapInput[$key] ?? '';
            if ($value !== '' && is_numeric($value) && is_finite((float)$value) && (float)$value >= 0) $filters[$key] = min((float)$value, 10000000);
        }
        $rating = $mapInput['min_rating'] ?? '';
        if (is_numeric($rating) && (float)$rating >= 1 && (float)$rating <= 5) $filters['min_rating'] = (float)$rating;
        $validSorts = ['newest', 'price_asc', 'price_desc', 'rating_desc', 'nearest', 'recommended'];
        if (!in_array($filters['sort'], $validSorts, true)) $filters['sort'] = 'newest';

        $categoryNames = (new \App\Models\StudioCategory())->getNames();
        if ($filters['category'] !== '' && !in_array($filters['category'], $categoryNames, true)) $filters['category'] = '';
        $rawFacilities = $mapInput['facilities'] ?? [];
        if (is_array($rawFacilities)) {
            $filters['facilities'] = array_values(array_unique(array_filter(array_map(static fn($value): int => filter_var($value, FILTER_VALIDATE_INT) ?: 0, array_slice($rawFacilities, 0, 30)), static fn(int $id): bool => $id > 0)));
        }

        $boundsKeys = ['south', 'north', 'west', 'east'];
        $boundsProvided = array_filter($boundsKeys, static fn(string $key): bool => isset($mapInput[$key]) && $mapInput[$key] !== '');
        if ($boundsProvided) {
            if (count($boundsProvided) !== 4) $this->json(['success' => false, 'message' => 'Map bounds are incomplete.'], 422);
            $bounds = [];
            foreach (['south' => [-90, 90], 'north' => [-90, 90], 'west' => [-180, 180], 'east' => [-180, 180]] as $key => [$minimum, $maximum]) {
                $value = filter_var($mapInput[$key], FILTER_VALIDATE_FLOAT);
                if ($value === false || !is_finite((float)$value) || $value < $minimum || $value > $maximum) $this->json(['success' => false, 'message' => 'Map bounds are invalid.'], 422);
                $bounds[$key] = (float)$value;
            }
            if ($bounds['south'] >= $bounds['north'] || $bounds['west'] >= $bounds['east']) $this->json(['success' => false, 'message' => 'Map bounds are invalid.'], 422);
            $filters += ['min_latitude' => $bounds['south'], 'max_latitude' => $bounds['north'], 'min_longitude' => $bounds['west'], 'max_longitude' => $bounds['east']];
        }

        $hasNearbyCenter = isset($mapInput['latitude']) || isset($mapInput['longitude']);
        if ($hasNearbyCenter) {
            $latitude = filter_var($mapInput['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($mapInput['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($latitude === false || $longitude === false || !is_finite((float)$latitude) || !is_finite((float)$longitude) || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                $this->json(['success' => false, 'message' => 'A valid latitude and longitude are required for a nearby map.'], 422);
            }
            $radius = filter_var($mapInput['radius'] ?? 25, FILTER_VALIDATE_INT);
            if ($radius === false || !in_array((int)$radius, [5, 10, 25, 50], true)) $radius = 25;
            $nearbySort = in_array($filters['sort'], ['nearest', 'rating_desc', 'price_asc', 'price_desc'], true) ? $filters['sort'] : 'nearest';
            $nearbyFilters = $filters;
            if (isset($bounds)) $nearbyFilters['bounds'] = $bounds;
            $nearbyResult = (new Studio())->searchNearby((float)$latitude, (float)$longitude, (int)$radius, $nearbySort, $filters['category'], $filters['city'], 0, 300, $filters['q'], $nearbyFilters);
            $rows = $nearbyResult['studios'];
            $hasMore = $nearbyResult['has_more'];
        } else {
            $filters['has_coordinates'] = true;
            $rows = (new Studio())->searchStudios($filters, 301, 0);
            $hasMore = count($rows) > 300;
        }
        $studios = array_map(static function (array $studio): array {
            return [
                'id' => (int)$studio['id'], 'slug' => (string)($studio['slug'] ?? $studio['id']),
                'name' => (string)$studio['name'], 'category' => (string)($studio['category'] ?? ''),
                'address' => (string)($studio['address'] ?? ''), 'city' => (string)($studio['city'] ?? ''),
                'state' => (string)($studio['state'] ?? ''), 'pincode' => (string)($studio['pincode'] ?? ''),
                'latitude' => (float)$studio['latitude'], 'longitude' => (float)$studio['longitude'],
                'hourly_rate' => (float)($studio['hourly_rate'] ?? 0), 'is_verified' => (bool)$studio['is_verified'],
                'avg_rating' => $studio['avg_rating'] !== null ? round((float)$studio['avg_rating'], 1) : null,
                'review_count' => (int)$studio['review_count'], 'primary_image' => (string)($studio['primary_image'] ?? ''),
                'distance_km' => isset($studio['distance_km']) ? round((float)$studio['distance_km'], 1) : null,
            ];
        }, $rows);
        $this->json(['success' => true, 'studios' => array_slice($studios, 0, 300), 'has_more' => $hasMore]);
    }

    public function getAvailabilityJson(string $id): void {
        $studioId = (int)$id;
        $date = $_GET['date'] ?? date('Y-m-d');
        
        $studioModel = new Studio();
        $studio = $studioModel->find($studioId);
        if (!$studio || !empty($studio['deleted_at']) || empty($studio['is_approved']) || $studio['status'] !== 'active') {
            $this->json(['success' => false, 'message' => 'Studio not found.'], 404);
        }
        $availability = $studioModel->getAvailability($studioId, $date);

        $this->json([
            'success' => true,
            'data' => $availability
        ]);
    }
}
