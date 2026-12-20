<?php

namespace Tests\Unit;

use App\Services\Seo\UnicodeSlugger;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UnicodeSluggerTest extends TestCase
{
    protected UnicodeSlugger $slugger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->slugger = new UnicodeSlugger;
    }

    public function test_english_slug(): void
    {
        $this->assertSame(
            'quiet-2-bedroom-family-home-in-badda',
            $this->slugger->slugify('Quiet 2 Bedroom Family Home in Badda')
        );
    }

    public function test_bengali_slug_preserves_bengali_characters(): void
    {
        $this->assertSame(
            'বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা',
            $this->slugger->slugify('বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা')
        );
    }

    public function test_mixed_language_slug(): void
    {
        $this->assertSame(
            '2-bedroom-apartment-মিরপুর',
            $this->slugger->slugify('2 Bedroom Apartment - মিরপুর')
        );
    }

    public function test_english_numerals_and_punctuation_are_normalised(): void
    {
        $this->assertSame(
            'apartment-for-rent-in-dhaka',
            $this->slugger->slugify('  Apartment, for Rent -- in Dhaka!!  ')
        );
    }

    public function test_bengali_sentence_with_combining_marks_is_not_mangled(): void
    {
        $input = 'মিরপুরে সুন্দর একটি ফ্ল্যাট ভাড়া হবে';
        $expected = 'মিরপুরে-সুন্দর-একটি-ফ্ল্যাট-ভাড়া-হবে';

        $this->assertSame($expected, $this->slugger->slugify($input));

        // Every Bengali combining mark (category M) in the source must survive
        // the slug: Bengali vowel signs, virama, anusvara, chandrabindu, nukta.
        preg_match_all('/\p{M}/u', $input, $marks);
        $this->assertNotEmpty($marks[0], 'Test input must contain Bengali combining marks.');

        $slug = $this->slugger->slugify($input);
        foreach ($marks[0] as $mark) {
            $this->assertStringContainsString($mark, $slug);
        }
    }

    public function test_dependent_vowel_signs_and_ya_phala_are_preserved(): void
    {
        // বাড্ডায় contains ্ড + া + য় (virama + vowel sign + ya-phala).
        $slug = $this->slugger->slugify('বাড্ডায়');
        $this->assertSame('বাড্ডায়', $slug);
        $this->assertSame(mb_strlen('বাড্ডায়', 'UTF-8'), mb_strlen($slug, 'UTF-8'));
    }

    public function test_bengali_numerals_are_kept(): void
    {
        $this->assertSame('বাসা-২০২৬', $this->slugger->slugify('বাসা ২০২৬'));
    }

    public function test_empty_and_punctuation_only_titles_use_fallback(): void
    {
        $this->assertSame('listing', $this->slugger->slugify(''));
        $this->assertSame('listing', $this->slugger->slugify('!!! --- ???'));
        $this->assertSame('listing-20', $this->slugger->slugify('***', 'listing-20'));
    }

    public function test_fallback_with_path_separator_is_sanitised(): void
    {
        $this->assertSame('listing-20', $this->slugger->slugify('', 'listing/20'));
        $this->assertSame('listing', $this->slugger->slugify('', '///'));
    }

    public function test_invalid_utf8_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->slugger->slugify("bad\xB1\x31utf8");
    }

    public function test_output_is_stable_for_repeated_calls(): void
    {
        $input = 'বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা';
        $this->assertSame($this->slugger->slugify($input), $this->slugger->slugify($input));
    }

    public function test_no_random_or_numeric_suffix_is_appended(): void
    {
        $first = $this->slugger->slugify('2 Bedroom Family Home in Badda');
        $second = $this->slugger->slugify('2 Bedroom Family Home in Badda');

        $this->assertSame($first, $second);
        $this->assertMatchesRegularExpression('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $first);
    }
}
