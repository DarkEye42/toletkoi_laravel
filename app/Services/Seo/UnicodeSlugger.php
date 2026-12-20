<?php

declare(strict_types=1);

namespace App\Services\Seo;

use InvalidArgumentException;
use Normalizer;
use RuntimeException;

/**
 * Unicode-aware slug generator for ToLetKoi.
 *
 * Unlike Laravel's Str::slug() (which transliterates to ASCII and drops
 * Bengali glyphs), this keeps the original language: Latin, Bengali and mixed
 * scripts are preserved, combining marks (dependent vowel signs, virama,
 * nukta, anusvara, ...) are never stripped and no transliteration happens.
 */
final class UnicodeSlugger
{
    /**
     * Create a URL-safe slug from any UTF-8 text.
     *
     * @throws InvalidArgumentException When the input is not valid UTF-8.
     * @throws RuntimeException When PCRE / Unicode normalization fails.
     */
    public function slugify(string $value, string $fallback = 'listing'): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException('The supplied value is not valid UTF-8.');
        }

        $value = trim($value);

        // Prefer NFC normalization when ext-intl is available so that Bengali
        // combining sequences (e.g. ো = ে + া) have one canonical form. When
        // intl is unavailable the text is used as-is — glyphs are never dropped.
        if (class_exists(Normalizer::class)) {
            $normalized = Normalizer::normalize($value, Normalizer::FORM_C);

            if ($normalized === false) {
                throw new RuntimeException('Unicode normalization failed.');
            }

            $value = $normalized;
        }

        $value = mb_strtolower($value, 'UTF-8');

        // Keep letters (\p{L}), numbers (\p{N}, includes Bengali numerals ০-৯)
        // and combining marks (\p{M}, Bengali vowel signs etc.). Everything
        // else (punctuation, whitespace, symbols) becomes a single separator.
        $slug = preg_replace('/[^\p{L}\p{N}\p{M}]+/u', '-', $value);

        if ($slug === null) {
            throw new RuntimeException('Unicode slug generation failed.');
        }

        $slug = preg_replace('/-+/u', '-', $slug);

        if ($slug === null) {
            throw new RuntimeException('Slug separator normalization failed.');
        }

        $slug = trim($slug, '-');

        if ($slug === '') {
            $fallback = $this->slugifyFallback($fallback);

            return $fallback !== '' ? $fallback : 'listing';
        }

        return $slug;
    }

    /**
     * Normalize the fallback itself so a fallback such as "listing/20" cannot
     * inject path separators into a URL segment.
     */
    private function slugifyFallback(string $fallback): string
    {
        if (! mb_check_encoding($fallback, 'UTF-8')) {
            return 'listing';
        }

        $slug = preg_replace('/[^\p{L}\p{N}\p{M}]+/u', '-', mb_strtolower(trim($fallback), 'UTF-8'));

        if ($slug === null) {
            return 'listing';
        }

        return trim((string) preg_replace('/-+/u', '-', $slug), '-');
    }
}
