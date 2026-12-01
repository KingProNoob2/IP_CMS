<?php

namespace App\Services;

use App\Models\ScrapedAnimal;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use finfo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Scrapes captured animals (cats) with all text and pictures from
 * the City of Frydek-Mistek Municipal Police website.
 */
class AnimalScraperService
{
    public const BASE_URL = 'https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/';

    private const ALLOWED_HOST = 'www.frydekmistek.cz';

    private const MAX_PAGE_CEILING = 50;

    private const IMAGE_STORAGE_DIR = 'attachments';

    private const MAX_HTML_BYTES = 5 * 1024 * 1024; // 5 MB

    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024; // 10 MB

    /**
     * Allowed real MIME types for downloaded pictures.
     *
     * @var array<string, string>
     */
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Scrape listing pages and their animal detail pages, upserting results into MySQL.
     *
     * @param  int|null  $maxPages  Number of listing pages to scrape (null = all pages up to safety ceiling)
     * @param  bool  $downloadImages  When true, downloads pictures into private storage and links them via /api/attachments/
     * @return array{source: string, pages_scraped: int, animals_found: int, created: int, updated: int, images_downloaded: int}
     */
    public function scrape(?int $maxPages = 1, bool $downloadImages = true): array
    {
        $pageLimit = $maxPages === null
            ? self::MAX_PAGE_CEILING
            : max(1, min($maxPages, self::MAX_PAGE_CEILING));

        $currentUrl = self::BASE_URL;
        $visitedPages = [];
        $pagesScraped = 0;
        $animalsFound = 0;
        $created = 0;
        $updated = 0;
        $imagesDownloaded = 0;

        while ($currentUrl !== null && $pagesScraped < $pageLimit) {
            if (isset($visitedPages[$currentUrl]) || ! $this->isAllowedUrl($currentUrl)) {
                break;
            }
            $visitedPages[$currentUrl] = true;

            $listingHtml = $this->fetchHtml($currentUrl);
            $parsedListing = $this->parseListingPage($listingHtml);
            $pagesScraped++;

            foreach ($parsedListing['cards'] as $card) {
                $detailUrl = $card['url'];
                if (! $this->isAllowedUrl($detailUrl)) {
                    continue;
                }

                $animalsFound++;

                // Fetch the animal's detail page to get all text and all full-resolution pictures
                $detailHtml = $this->fetchHtml($detailUrl);
                $detail = $this->parseDetailPage($detailHtml, $card['title'], $card['thumbnail']);

                $sourceImages = $detail['images'];
                $storedImages = $sourceImages;

                if ($downloadImages && $sourceImages !== []) {
                    $downloadResult = $this->downloadImages($sourceImages);
                    $storedImages = $downloadResult['urls'];
                    $imagesDownloaded += $downloadResult['downloaded_count'];
                }

                $existing = ScrapedAnimal::where('source_url', $detailUrl)->first();

                $attributes = [
                    'title' => $detail['title'],
                    'content' => $detail['content'],
                    'capture_date' => $detail['capture_date'],
                    'images' => $storedImages,
                    'source_images' => $sourceImages,
                    'scraped_at' => now('UTC'),
                ];

                if ($existing) {
                    $existing->update($attributes);
                    $updated++;
                } else {
                    ScrapedAnimal::create(array_merge(['source_url' => $detailUrl], $attributes));
                    $created++;
                }
            }

            $currentUrl = $parsedListing['next_page'];
        }

        return [
            'source' => self::BASE_URL,
            'pages_scraped' => $pagesScraped,
            'animals_found' => $animalsFound,
            'created' => $created,
            'updated' => $updated,
            'images_downloaded' => $imagesDownloaded,
        ];
    }

    /**
     * Parse a listing page into an array of animal card summaries plus the optional next-page URL.
     *
     * @return array{cards: list<array{url: string, title: string, thumbnail: ?string}>, next_page: ?string}
     */
    public function parseListingPage(string $html): array
    {
        $xpath = $this->createXPath($html);
        $cards = [];
        $seenUrls = [];

        $articleNodes = $xpath->query('//main//article[contains(@class, "card-item")]');
        if ($articleNodes !== false) {
            foreach ($articleNodes as $article) {
                if (! $article instanceof DOMElement) {
                    continue;
                }

                $href = $xpath->query('.//a[@href]/@href', $article)->item(0)?->nodeValue;
                $url = $href !== null ? $this->normalizeUrl(trim($href)) : null;

                if ($url === null || isset($seenUrls[$url])) {
                    continue;
                }
                $seenUrls[$url] = true;

                $titleNode = $xpath->query('.//h3', $article)->item(0);
                $title = $this->cleanText($titleNode?->textContent ?? '');

                $imgNode = $xpath->query('.//img', $article)->item(0);
                $thumbnail = $imgNode instanceof DOMElement ? $this->extractBestImageUrl($imgNode) : null;

                $cards[] = [
                    'url' => $url,
                    'title' => $title,
                    'thumbnail' => $thumbnail,
                ];
            }
        }

        $nextHref = $xpath->query('//main//nav[contains(@class, "pagination")]//a[contains(@class, "next")]/@href')->item(0)?->nodeValue;
        $nextPage = $nextHref !== null ? $this->normalizeUrl(trim($nextHref)) : null;

        return [
            'cards' => $cards,
            'next_page' => $nextPage,
        ];
    }

    /**
     * Parse an animal detail page to extract the full title, capture date, all text, and all pictures.
     *
     * @return array{title: string, content: string, capture_date: ?string, images: list<string>}
     */
    public function parseDetailPage(string $html, string $fallbackTitle = '', ?string $fallbackImage = null): array
    {
        $xpath = $this->createXPath($html);

        $h1Text = $this->cleanText($xpath->query('//main//article//h1')->item(0)?->textContent ?? '');
        $title = $h1Text !== '' ? $h1Text : $fallbackTitle;

        $contentRoot = $xpath->query('//main//article//*[contains(@class, "wysiwyg-content")]')->item(0);

        $textLines = [];
        $images = [];

        if ($contentRoot instanceof DOMElement) {
            // 1. Collect all pictures in order (preferring full-resolution srcset entries)
            $imgNodes = $xpath->query('.//img', $contentRoot);
            if ($imgNodes !== false) {
                foreach ($imgNodes as $img) {
                    if (! $img instanceof DOMElement) {
                        continue;
                    }
                    $imageUrl = $this->extractBestImageUrl($img);
                    if ($imageUrl !== null && ! in_array($imageUrl, $images, true)) {
                        $images[] = $imageUrl;
                    }
                }
            }

            // 2. Collect all readable text blocks (list items, paragraphs, headings, captions, etc.)
            $textNodes = $xpath->query('.//li | .//p | .//h2 | .//h3 | .//h4 | .//figcaption | .//blockquote', $contentRoot);
            if ($textNodes !== false) {
                foreach ($textNodes as $node) {
                    $line = $this->cleanText($node->textContent);
                    if ($line !== '' && ! in_array($line, $textLines, true)) {
                        $textLines[] = $line;
                    }
                }
            }

            // Fallback: if the detail page placed plain text directly inside wysiwyg-content without <p>/<li>
            if ($textLines === []) {
                $fallbackText = $this->cleanText($contentRoot->textContent);
                if ($fallbackText !== '') {
                    $textLines[] = $fallbackText;
                }
            }
        }

        if ($images === [] && $fallbackImage !== null) {
            $images[] = $fallbackImage;
        }

        return [
            'title' => $title,
            'content' => implode("\n", $textLines),
            'capture_date' => $this->extractCaptureDate($title),
            'images' => $images,
        ];
    }

    /**
     * Download remote images into Laravel's private local storage disk and return /api/attachments/ URLs.
     * Already-downloaded images (matched by SHA-256 of the source URL) are reused without re-downloading.
     *
     * @param  list<string>  $imageUrls
     * @return array{urls: list<string>, downloaded_count: int}
     */
    protected function downloadImages(array $imageUrls): array
    {
        $disk = Storage::disk('local');
        $resolvedUrls = [];
        $downloadedCount = 0;

        foreach ($imageUrls as $url) {
            if (! $this->isAllowedUrl($url)) {
                continue;
            }

            $hash = hash('sha256', $url);

            // Check if this exact image URL was already downloaded in an earlier scrape
            $alreadyStored = $this->findExistingStoredImage($hash);
            if ($alreadyStored !== null) {
                $resolvedUrls[] = '/api/attachments/'.$alreadyStored;

                continue;
            }

            try {
                $response = Http::timeout(15)
                    ->connectTimeout(5)
                    ->withoutRedirecting()
                    ->withUserAgent('IP_CMS-Scraper/1.0')
                    ->get($url);

                if (! $response->successful()) {
                    $resolvedUrls[] = $url;

                    continue;
                }

                $contentLength = $response->header('Content-Length');
                if (is_numeric($contentLength) && (int) $contentLength > self::MAX_IMAGE_BYTES) {
                    $resolvedUrls[] = $url;

                    continue;
                }

                $bytes = $response->body();
                if ($bytes === '' || strlen($bytes) > self::MAX_IMAGE_BYTES) {
                    $resolvedUrls[] = $url;

                    continue;
                }

                // Inspect actual file bytes (not URL extension) to verify image MIME type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->buffer($bytes) ?: '';
                $extension = self::ALLOWED_IMAGE_MIMES[$mime] ?? null;

                if ($extension === null) {
                    $resolvedUrls[] = $url;

                    continue;
                }

                $filename = 'scraped-'.$hash.'.'.$extension;
                $disk->put(self::IMAGE_STORAGE_DIR.'/'.$filename, $bytes);

                $resolvedUrls[] = '/api/attachments/'.$filename;
                $downloadedCount++;
            } catch (\Throwable $e) {
                Log::warning('Failed to download scraped animal image', [
                    'url' => $url,
                    'error' => $e->getMessage(),
                ]);
                $resolvedUrls[] = $url;
            }
        }

        return [
            'urls' => $resolvedUrls,
            'downloaded_count' => $downloadedCount,
        ];
    }

    /**
     * Find an already-stored scraped image by its URL hash.
     */
    private function findExistingStoredImage(string $hash): ?string
    {
        $disk = Storage::disk('local');

        foreach (self::ALLOWED_IMAGE_MIMES as $extension) {
            $filename = 'scraped-'.$hash.'.'.$extension;
            if ($disk->exists(self::IMAGE_STORAGE_DIR.'/'.$filename)) {
                return $filename;
            }
        }

        return null;
    }

    /**
     * Fetch HTML from an allow-listed URL using Laravel's HTTP client.
     */
    private function fetchHtml(string $url): string
    {
        if (! $this->isAllowedUrl($url)) {
            throw new RuntimeException("Blocked request to disallowed URL: {$url}");
        }

        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->withoutRedirecting()
            ->withUserAgent('IP_CMS-Scraper/1.0')
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Failed to fetch {$url} (HTTP {$response->status()}).");
        }

        $contentLength = $response->header('Content-Length');
        if (is_numeric($contentLength) && (int) $contentLength > self::MAX_HTML_BYTES) {
            throw new RuntimeException("Response from {$url} exceeds maximum allowed HTML size.");
        }

        $body = $response->body();
        if (strlen($body) > self::MAX_HTML_BYTES) {
            throw new RuntimeException("Response from {$url} exceeds maximum allowed HTML size.");
        }

        return $body;
    }

    /**
     * Load HTML safely with libxml external network loading disabled (LIBXML_NONET).
     */
    private function createXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($dom);
    }

    /**
     * Pick the highest-resolution image URL from an <img> element's srcset or src attribute.
     */
    private function extractBestImageUrl(DOMElement $img): ?string
    {
        $srcset = trim($img->getAttribute('srcset'));
        if ($srcset !== '') {
            $bestUrl = null;
            $bestWidth = -1;

            foreach (explode(',', $srcset) as $entry) {
                $parts = preg_split('/\s+/', trim($entry));
                if (! $parts || empty($parts[0])) {
                    continue;
                }

                $candidate = $this->normalizeUrl($parts[0]);
                if ($candidate === null || ! $this->isAllowedUrl($candidate)) {
                    continue;
                }

                $width = 0;
                if (isset($parts[1]) && preg_match('/^(\d+)w$/', $parts[1], $m)) {
                    $width = (int) $m[1];
                }

                if ($width > $bestWidth) {
                    $bestWidth = $width;
                    $bestUrl = $candidate;
                }
            }

            if ($bestUrl !== null) {
                return $bestUrl;
            }
        }

        $src = trim($img->getAttribute('src'));
        $normalized = $src !== '' ? $this->normalizeUrl($src) : null;

        return ($normalized !== null && $this->isAllowedUrl($normalized)) ? $normalized : null;
    }

    /**
     * Extract Czech date (DD. MM. YYYY) from titles like "Odchyt 07. 11. 2026: (...)".
     */
    private function extractCaptureDate(string $title): ?string
    {
        if (preg_match('/(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})/', $title, $matches)) {
            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];

            if (checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Collapse excess whitespace and trim extracted HTML text.
     */
    private function cleanText(string $text): string
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', $decoded);

        return trim($normalized ?? '');
    }

    /**
     * Convert relative paths into full https://www.frydekmistek.cz URLs.
     */
    private function normalizeUrl(string $url): ?string
    {
        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return 'https://'.self::ALLOWED_HOST.$url;
        }

        return $url;
    }

    /**
     * Strict SSRF allow-list: only allow standard HTTPS (port 443) URLs on www.frydekmistek.cz
     * with no embedded credentials.
     */
    private function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        return $scheme === 'https' && $host === self::ALLOWED_HOST;
    }
}
