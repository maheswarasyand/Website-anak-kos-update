<?php

namespace Tests\Unit;

use App\Support\KosQueryParser;
use PHPUnit\Framework\TestCase;

class KosQueryParserTest extends TestCase
{
    private const AREAS = ['Meruya', 'Joglo', 'Karang Tengah', 'Kebon Jeruk'];

    public function test_it_understands_a_full_sentence(): void
    {
        $result = KosQueryParser::parse('Cari kos putri dekat kampus ada AC dan wifi maksimal 1,5 juta yang masih ada', self::AREAS);

        $this->assertTrue($result['understood']);
        $this->assertSame('putri', $result['filters']['gender']);
        $this->assertSame(1500000, $result['filters']['maxPrice']);
        $this->assertEqualsCanonicalizing(['ac', 'wifi'], $result['filters']['facilities']);
        $this->assertTrue($result['filters']['onlyAvailable']);
        $this->assertSame('jarak', $result['filters']['sort']);
    }

    public function test_it_finds_known_areas_and_prefers_the_longest_match(): void
    {
        $result = KosQueryParser::parse('kos murah di karang tengah dengan kamar mandi dalam', self::AREAS);

        $this->assertSame('Karang Tengah', $result['filters']['area']);
        $this->assertSame(['kamar_mandi_dalam'], $result['filters']['facilities']);
        $this->assertSame('termurah', $result['filters']['sort']);
    }

    public function test_male_keywords_and_plain_price_numbers_work(): void
    {
        $result = KosQueryParser::parse('kos cowok budget 1.200.000 di Meruya', self::AREAS);

        $this->assertSame('putra', $result['filters']['gender']);
        $this->assertSame(1200000, $result['filters']['maxPrice']);
        $this->assertSame('Meruya', $result['filters']['area']);
    }

    public function test_unknown_text_is_not_understood(): void
    {
        $result = KosQueryParser::parse('halo apa kabar', self::AREAS);

        $this->assertFalse($result['understood']);
        $this->assertSame(0, $result['filters']['maxPrice']);
    }
}
