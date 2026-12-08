<?php

namespace App\Services;

class YouTubeIntroLink
{
    /**
     * Extract the 11-character YouTube video id from common YouTube URL shapes.
     */
    public function videoId(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $videoId = null;

        if ($host === 'youtu.be') {
            $videoId = trim($parts['path'] ?? '', '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;

            if (! is_string($videoId) && preg_match('~/(?:embed|shorts)/([A-Za-z0-9_-]{11})~', $parts['path'] ?? '', $matches)) {
                $videoId = $matches[1];
            }
        }

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) ? $videoId : null;
    }

    public function isValid(?string $url): bool
    {
        return $this->videoId($url) !== null;
    }

    /**
     * @throws InvalidArgumentException when the URL is present but not a valid YouTube video URL
     */
    public function embedUrl(?string $url): ?string
    {
        $videoId = $this->videoId($url);

        if ($url !== null && $url !== '' && $videoId === null) {
            throw new InvalidArgumentException('Link video pengantar harus berupa URL YouTube yang valid.');
        }

        return $videoId === null ? null : 'https://www.youtube-nocookie.com/embed/'.$videoId;
    }
}
