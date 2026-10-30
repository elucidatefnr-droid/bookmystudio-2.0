<?php
/**
 * StudioHub Home & Pages Controller
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Studio;
use App\Models\Cms;
use App\Core\Auth;
use App\Models\Booking;
use App\Models\BlogPost;

class HomeController extends Controller {

    private function getPublicPlatformStats(Studio $studioModel): array {
        $bookingModel = new Booking();
        return [
            'active_studios' => (int)($studioModel->queryOne("SELECT COUNT(*) AS total FROM studios WHERE status = 'active' AND is_approved = 1 AND deleted_at IS NULL")['total'] ?? 0),
            'completed_bookings' => (int)($bookingModel->queryOne("SELECT COUNT(*) AS total FROM bookings WHERE status = 'completed'")['total'] ?? 0),
            'cities' => count($studioModel->getPublicListingCities()),
            'categories' => count((new \App\Models\StudioCategory())->getNames()),
        ];
    }

    public function index(): void {
        if (Auth::role() === 'owner') {
            $this->redirect('/owner/dashboard');
            return;
        }

        $studioModel = new Studio();
        $featuredStudios = $studioModel->searchStudios(['sort' => 'rating_desc']);
        $featuredStudios = array_slice($featuredStudios, 0, 6);

        $categories = (new \App\Models\StudioCategory())->getNames();
        $nextBooking = null;
        if (Auth::role() === 'user') {
            $nextBooking = (new Booking())->getNextUserBooking((int)Auth::id());
        }

        $this->view('home', [
            'pageTitle' => 'BookMyStudio | Book Studios for Rent Near You',
            'metaDescription' => 'Find studios for rent near you with BookMyStudio. Book podcast, recording, photography, video and teaching studios by the hour across India.',
            'canonicalUrl' => rtrim(APP_URL, '/') . '/',
            'featuredStudios' => $featuredStudios,
            'listingCities' => $studioModel->getPublicListingCities(),
            'categories' => $categories,
            'nextBooking' => $nextBooking,
            'aboutStats' => $this->getPublicPlatformStats($studioModel)
        ]);
    }

    public function page(string $slug): void {
        if ($slug === 'about') {
            $this->view('pages/about', [
                'pageTitle' => 'About BookMyStudio | Find Your Creative Space',
                'metaDescription' => 'Learn how BookMyStudio helps creators find studio spaces and helps studio owners reach more customers.',
                'canonicalUrl' => rtrim(APP_URL, '/') . '/page/about',
            ]);
            return;
        }

        if ($slug === 'how-it-works') {
            $this->view('pages/how-it-works', [
                'pageTitle' => 'How BookMyStudio Works | Booking & Studio Owner Guide',
                'metaDescription' => 'Step-by-step guide to finding a studio, sending a booking request, managing your reservation, and listing a studio on BookMyStudio.',
                'canonicalUrl' => rtrim(APP_URL, '/') . '/page/how-it-works',
            ]);
            return;
        }

        if ($slug === 'contact') {
            $this->view('pages/contact', [
                'pageTitle' => 'Contact BookMyStudio',
                'metaDescription' => 'Contact BookMyStudio by email or phone for help with studios, bookings, or listing your space.',
                'canonicalUrl' => rtrim(APP_URL, '/') . '/page/contact'
            ]);
            return;
        }

        $cmsModel = new Cms();
        $page = $cmsModel->getBySlug($slug);

        if (!$page) {
            $this->notFound();
            return;
        }

        $this->view('pages/cms', [
            'pageTitle' => $page['title'],
            'page' => $page
        ]);
    }

    public function comingSoon(string $feature): void {
        $features = [
            'photographer' => ['Photographer bookings', 'Find and book talented photographers for your next project.'],
            'videographer' => ['Videographer bookings', 'Discover videographers for events, productions, and creative work.'],
            'equipment' => ['Equipment rentals', 'Find cameras, lighting, and production equipment for your next shoot.'],
        ];

        if (!isset($features[$feature])) {
            $this->notFound();
            return;
        }

        [$featureTitle, $featureDescription] = $features[$feature];
        $this->view('pages/coming-soon', [
            'pageTitle' => $featureTitle . ' | Coming Soon - BookMyStudio',
            'featureTitle' => $featureTitle,
            'featureDescription' => $featureDescription,
            'canonicalUrl' => rtrim(APP_URL, '/') . '/coming-soon/' . rawurlencode($feature),
        ]);
    }

    public function blogs(): void {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $listing = (new BlogPost())->publishedPage($page === false ? 1 : (int)$page);
        $baseUrl = rtrim(APP_URL, '/') . '/blogs';
        $pageTitle = $listing['page'] > 1 ? 'Stories & Tips - Page ' . $listing['page'] . ' | BookMyStudio' : 'Stories & Tips | BookMyStudio';
        $blogSchema = ['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'BookMyStudio Blog', 'description' => 'Creative studio stories, ideas, and practical guides.', 'url' => $baseUrl,
            'blogPost' => array_map(static fn(array $post): array => ['@type' => 'BlogPosting', 'headline' => $post['title'], 'description' => $post['excerpt'], 'url' => $baseUrl . '/' . rawurlencode($post['slug']), 'datePublished' => date(DATE_ATOM, strtotime($post['published_at']))], $listing['posts'])];
        $this->view('blog/index', [
            'pageTitle' => $pageTitle,
            'metaDescription' => 'Read practical tips, studio stories, and creative guides from BookMyStudio.',
            'canonicalUrl' => $listing['page'] > 1 ? $baseUrl . '?page=' . $listing['page'] : $baseUrl,
            'ogImage' => $this->absoluteUrl($listing['posts'][0]['cover_image'] ?? null),
            'ogImageAlt' => $listing['posts'][0]['title'] ?? 'BookMyStudio creative studio stories',
            'schemaData' => $blogSchema,
            ...$listing
        ]);
    }

    public function blog(string $slug): void {
        $post = (new BlogPost())->publishedBySlug($slug);
        if (!$post) { $this->notFound(); return; }
        $articleUrl = rtrim(APP_URL, '/') . '/blogs/' . rawurlencode($post['slug']);
        $coverImageUrl = $this->absoluteUrl($post['cover_image'] ?? null);
        $blogPostingSchema = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post['title'], 'description' => $post['excerpt'],
            'datePublished' => date(DATE_ATOM, strtotime($post['published_at'])), 'dateModified' => date(DATE_ATOM, strtotime($post['updated_at'] ?? $post['published_at'])),
            'author' => ['@type' => 'Organization', 'name' => 'BookMyStudio'], 'publisher' => ['@type' => 'Organization', 'name' => 'BookMyStudio', 'logo' => ['@type' => 'ImageObject', 'url' => rtrim(APP_URL, '/') . '/images/bookmystudio-logo.png']],
            'inLanguage' => 'en-IN', 'wordCount' => str_word_count(strip_tags((string)$post['content'])),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $articleUrl]];
        if ($coverImageUrl) $blogPostingSchema['image'] = [$coverImageUrl];
        $breadcrumbSchema = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rtrim(APP_URL, '/') . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => rtrim(APP_URL, '/') . '/blogs'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post['title'], 'item' => $articleUrl]
        ]];
        $this->view('blog/article', [
            'pageTitle' => mb_substr(trim((string)$post['title']), 0, 58) . ' | BookMyStudio',
            'metaDescription' => mb_substr(trim((string)$post['excerpt']), 0, 160),
            'canonicalUrl' => $articleUrl,
            'ogType' => 'article',
            'ogImage' => $coverImageUrl,
            'ogImageAlt' => $post['title'],
            'articlePublishedAt' => date(DATE_ATOM, strtotime($post['published_at'])),
            'articleModifiedAt' => date(DATE_ATOM, strtotime($post['updated_at'] ?? $post['published_at'])),
            'schemaData' => [$blogPostingSchema, $breadcrumbSchema],
            'post' => $post,
            'articleHtml' => $this->formatArticle((string)$post['content'])
        ]);
    }

    private function absoluteUrl(?string $url): ?string {
        $url = trim((string)$url);
        if ($url === '') return null;
        if (preg_match('~^https?://~i', $url)) return $url;
        return rtrim(APP_URL, '/') . '/' . ltrim($url, '/');
    }

    private function formatArticle(string $content): string {
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];
        $html = ''; $paragraph = []; $listOpen = false;
        $flushParagraph = static function () use (&$html, &$paragraph): void {
            if ($paragraph) { $html .= '<p>' . implode(' ', array_map(static fn($line) => htmlspecialchars($line, ENT_QUOTES, 'UTF-8'), $paragraph)) . '</p>'; $paragraph = []; }
        };
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') { $flushParagraph(); if ($listOpen) { $html .= '</ul>'; $listOpen = false; } continue; }
            if (preg_match('/^(#{1,3})\s+(.+)$/', $line, $match)) {
                $flushParagraph(); if ($listOpen) { $html .= '</ul>'; $listOpen = false; }
                $level = min(4, strlen($match[1]) + 1); $text = htmlspecialchars($match[2], ENT_QUOTES, 'UTF-8');
                $html .= "<h{$level}>{$text}</h{$level}>"; continue;
            }
            if (preg_match('/^[-*]\s+(.+)$/', $line, $match)) {
                $flushParagraph(); if (!$listOpen) { $html .= '<ul>'; $listOpen = true; }
                $html .= '<li>' . htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8') . '</li>'; continue;
            }
            if ($listOpen) { $html .= '</ul>'; $listOpen = false; }
            $paragraph[] = $line;
        }
        $flushParagraph(); if ($listOpen) $html .= '</ul>';
        return $html;
    }

    public function robots(): void {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /owner/\nDisallow: /user/\nDisallow: /api/\nDisallow: /login\nDisallow: /register\nSitemap: " . rtrim(APP_URL, '/') . "/sitemap.xml\n";
    }

    public function blogFeed(): void {
        $posts = (new BlogPost())->latestPublished();
        $baseUrl = rtrim(APP_URL, '/');
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<rss version="2.0"><channel><title>BookMyStudio Blog</title><link>' . htmlspecialchars($baseUrl . '/blogs', ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</link><description>Creative studio stories, ideas, and practical guides.</description><language>en-IN</language>';
        foreach ($posts as $post) {
            $url = $baseUrl . '/blogs/' . rawurlencode($post['slug']);
            echo '<item><title>' . htmlspecialchars($post['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</title><link>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</link><guid isPermaLink="true">' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</guid><description>' . htmlspecialchars($post['excerpt'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</description><pubDate>' . date(DATE_RSS, strtotime($post['published_at'])) . '</pubDate></item>';
        }
        echo '</channel></rss>';
    }

    public function sitemap(): void {
        $studioModel = new Studio();
        $studios = $studioModel->searchStudios(['sort' => 'newest']);
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        $urls = [['loc' => rtrim(APP_URL, '/') . '/', 'lastmod' => null], ['loc' => rtrim(APP_URL, '/') . '/studios', 'lastmod' => null], ['loc' => rtrim(APP_URL, '/') . '/studios-near-me', 'lastmod' => null], ['loc' => rtrim(APP_URL, '/') . '/blogs', 'lastmod' => null]];
        foreach ($studios as $studio) {
            if (!empty($studio['slug'])) $urls[] = ['loc' => rtrim(APP_URL, '/') . '/studios/' . rawurlencode($studio['slug']), 'lastmod' => $studio['updated_at'] ?? null];
        }
        foreach ((new BlogPost())->publishedForSitemap() as $post) $urls[] = ['loc' => rtrim(APP_URL, '/') . '/blogs/' . rawurlencode($post['slug']), 'lastmod' => $post['updated_at'] ?? $post['published_at'], 'image' => $this->absoluteUrl($post['cover_image'] ?? null), 'imageTitle' => $post['title']];
        $seen = [];
        foreach ($urls as $url) {
            if (isset($seen[$url['loc']])) continue;
            $seen[$url['loc']] = true;
            echo '<url><loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if (!empty($url['lastmod'])) echo '<lastmod>' . date('Y-m-d', strtotime($url['lastmod'])) . '</lastmod>';
            if (!empty($url['image'])) echo '<image:image><image:loc>' . htmlspecialchars($url['image'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</image:loc><image:title>' . htmlspecialchars($url['imageTitle'] ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</image:title></image:image>';
            echo '</url>';
        }
        echo '</urlset>';
    }

    public function notFound(): void {
        $this->view('errors/404', ['pageTitle' => '404 - Page Not Found']);
    }
}
