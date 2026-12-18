<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Computes title-based similarity scores for live duplicate-question suggestions.
 */
class QuestionSimilarity
{
    private const STOPWORDS = [
        'la', 'gi', 'cua', 'va', 'trong', 'cho', 've', 'voi', 'khi', 'nao',
        'lam', 'sao', 'cach', 'de', 'co', 'khong', 'duoc', 'bi', 'cac', 'mot',
        'nhung', 'nay', 'do', 'em', 'minh', 'ban', 'hoi', 'thac', 'mac', 'thi',
        'ma', 'tu', 'tren', 'duoi', 'ra', 'vao', 'nhu', 'the', 'nen', 'can',
        'muon', 'giup', 'nho', 'xin', 'hay', 'hoac', 'biet', 'hieu', 'bai',
        'cau', 'van', 'tai', 'vi', 'bang', 'den', 'toi', 'moi', 'nhat', 'qua',
        'chi', 'lai', 'di', 'se', 'da', 'dang', 'phai', 'viec', 'luc', 'sau',
        'truoc', 'ngay', 'theo', 'neu', 'vay', 'nhe', 'nha', 'a', 'an', 'and',
        'are', 'as', 'at', 'be', 'between', 'by', 'do', 'does', 'for', 'from',
        'how', 'in', 'is', 'it', 'of', 'on', 'or', 'should', 'that', 'the',
        'this', 'to', 'use', 'what', 'when', 'where', 'which', 'why', 'with',
    ];

    private const WEAK_FRAMING_WORDS = [
        'phan', 'biet', 'khac', 'nhau', 'giong', 'cai', 'dat', 'hoat', 'dong',
        'tao', 'viet', 'loi', 'sua', 'khac', 'phuc', 'su', 'dung', 'cau',
        'hinh', 'tim', 'kiem', 'toi', 'uu', 'xu', 'ly', 'giai', 'thich',
        'so', 'sanh', 'hien', 'thi', 'chuyen', 'doi', 'difference', 'install',
        'error', 'fix', 'create', 'compare',
    ];

    /**
     * Extract meaningful search keywords (accent-folded) for database candidate filtering.
     *
     * @return list<string>
     */
    public static function extractKeywords(string $input): array
    {
        $tokens = self::tokenize($input);

        return collect($tokens)
            ->sortByDesc('weight')
            ->pluck('raw')
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * Accent-insensitive & short-token-aware text search matcher (handles C++, C#, unaccented Vietnamese).
     */
    public static function matchesSearchText(string $query, string $title, string $body = ''): bool
    {
        $normalizedQuery = self::normalizePhrase($query);
        if ($normalizedQuery === '') {
            return true;
        }

        $haystack = self::normalizePhrase($title . ' ' . $body);
        if (str_contains($haystack, $normalizedQuery)) {
            return true;
        }

        $tokens = self::tokenize($query);
        if ($tokens === []) {
            return false;
        }

        foreach ($tokens as $token) {
            if (! str_contains($haystack, $token['ascii'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Filter and rank candidate questions by title relevance against the user's input.
     *
     * @param  iterable<int, object{id: int|string, title: string}>  $candidates
     * @return Collection<int, object{id: int|string, title: string}>
     */
    public static function rank(string $input, iterable $candidates, int $limit = 5): Collection
    {
        $queryTokens = self::tokenize($input);
        if ($queryTokens === []) {
            return collect();
        }

        $strongQueryTokens = array_values(array_filter($queryTokens, fn (array $token) => $token['weight'] >= 1.0));
        $totalWeight = array_sum(array_column($queryTokens, 'weight'));
        $normalizedQueryPhrase = self::normalizePhrase($input);

        return collect($candidates)
            ->map(function ($candidate) use ($queryTokens, $strongQueryTokens, $totalWeight, $normalizedQueryPhrase) {
                $score = self::scoreCandidate(
                    (string) $candidate->title,
                    $queryTokens,
                    $strongQueryTokens,
                    $totalWeight,
                    $normalizedQueryPhrase
                );

                return $score > 0 ? ['item' => $candidate, 'score' => $score] : null;
            })
            ->filter()
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('item')
            ->values();
    }

    private static function scoreCandidate(
        string $title,
        array $queryTokens,
        array $strongQueryTokens,
        float $totalWeight,
        string $normalizedQueryPhrase
    ): float {
        $titleTokens = self::tokenize($title, includeStopwords: false);
        if ($titleTokens === []) {
            return 0.0;
        }

        $matchedWeight = 0.0;
        $matchedStrongCount = 0;
        $matchedTotalCount = 0;

        foreach ($queryTokens as $qToken) {
            $bestMatchFactor = 0.0;
            foreach ($titleTokens as $tToken) {
                $factor = self::tokenMatchFactor($qToken, $tToken);
                if ($factor > $bestMatchFactor) {
                    $bestMatchFactor = $factor;
                }
            }

            if ($bestMatchFactor > 0.0) {
                $matchedTotalCount++;
                $matchedWeight += $qToken['weight'] * $bestMatchFactor;
                if ($qToken['weight'] >= 1.0) {
                    $matchedStrongCount++;
                }
            }
        }

        if ($matchedTotalCount === 0) {
            return 0.0;
        }

        // If the query has domain/strong keywords, never suggest a post based solely on framing words.
        if ($strongQueryTokens !== [] && $matchedStrongCount === 0) {
            return 0.0;
        }

        $normalizedTitlePhrase = self::normalizePhrase($title);
        $hasPhraseMatch = mb_strlen($normalizedQueryPhrase) >= 6
            && str_contains($normalizedTitlePhrase, $normalizedQueryPhrase);

        if (count($strongQueryTokens) >= 2 && $matchedStrongCount < 2 && ! $hasPhraseMatch) {
            return 0.0;
        }

        $coverage = $totalWeight > 0 ? ($matchedWeight / $totalWeight) : 0.0;
        if ($coverage < 0.45 && ! $hasPhraseMatch) {
            return 0.0;
        }

        $titleWeight = array_sum(array_column($titleTokens, 'weight')) ?: 1.0;
        $precision = min(1.0, $matchedWeight / $titleWeight);

        return ($coverage * 0.65) + ($precision * 0.35) + ($hasPhraseMatch ? 0.5 : 0.0);
    }

    private static function tokenMatchFactor(array $qToken, array $tToken): float
    {
        if ($qToken['raw'] === $tToken['raw']) {
            return 1.0;
        }

        if ($qToken['ascii'] === $tToken['ascii']) {
            return 0.9;
        }

        if (mb_strlen($qToken['ascii']) >= 4 && mb_strlen($tToken['ascii']) >= 4) {
            if (str_contains($tToken['ascii'], $qToken['ascii']) || str_contains($qToken['ascii'], $tToken['ascii'])) {
                return 0.65;
            }
        }

        return 0.0;
    }

    /**
     * @return list<array{raw: string, ascii: string, weight: float}>
     */
    private static function tokenize(string $text, bool $includeStopwords = false): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        preg_match_all('/[a-z0-9\p{L}]+(?:\+\+|#)?/u', $lower, $matches);

        $seen = [];
        $tokens = [];

        foreach ($matches[0] ?? [] as $raw) {
            $ascii = mb_strtolower(Str::ascii($raw), 'UTF-8');
            if ($ascii === '' || isset($seen[$ascii])) {
                continue;
            }

            if (mb_strlen($ascii) < 2 && ! in_array($ascii, ['c', 'r'], true)) {
                continue;
            }

            if (! $includeStopwords && in_array($ascii, self::STOPWORDS, true)) {
                continue;
            }

            $seen[$ascii] = true;
            $weight = in_array($ascii, self::WEAK_FRAMING_WORDS, true) ? 0.35 : 1.0;

            $tokens[] = [
                'raw' => $raw,
                'ascii' => $ascii,
                'weight' => $weight,
            ];
        }

        return $tokens;
    }

    private static function normalizePhrase(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(Str::ascii($text), 'UTF-8')) ?? '');
    }
}
