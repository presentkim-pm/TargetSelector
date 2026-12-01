<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\libmultilingual\Language;
use PHPUnit\Framework\TestCase;

final class LocaleResourceTest extends TestCase{

    private static function load(string $locale) : Language{
        return Language::fromFile(dirname(__DIR__) . "/resources/locale/$locale.ini", $locale)
            ?? self::fail("Locale file $locale.ini is not loadable");
    }

    public function testKoreanHasTheSameKeysAsEnglish() : void{
        $eng = array_keys(parse_ini_file(dirname(__DIR__) . "/resources/locale/eng.ini", false, INI_SCANNER_RAW) ?: []);
        $kor = array_keys(parse_ini_file(dirname(__DIR__) . "/resources/locale/kor.ini", false, INI_SCANNER_RAW) ?: []);
        sort($eng);
        sort($kor);
        self::assertSame($eng, $kor);
    }

    public function testKoreanParticles() : void{
        $kor = self::load("kor");
        $translator = new \kim\present\libmultilingual\Translator([self::load("eng"), $kor]);
        self::assertSame(
            "foo는 알 수 없는 인자입니다",
            $translator->translate("targetselector.argument.unknown", ["foo"], "kor")
        );
        self::assertSame(
            "봇은 알 수 없는 인자입니다",
            $translator->translate("targetselector.argument.unknown", ["봇"], "kor")
        );
    }
}
