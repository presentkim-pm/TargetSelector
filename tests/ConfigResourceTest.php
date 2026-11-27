<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\permission\PermissionParser;

final class ConfigResourceTest extends TestCase{

    /** @return iterable<string, array{string}> */
    public static function languageProvider() : iterable{
        foreach(glob(dirname(__DIR__) . '/resources/lang/*/config.yml') as $file){
            yield basename(dirname($file)) => [$file];
        }
    }

    #[DataProvider('languageProvider')]
    public function testDefaultsAreParsable(string $file) : void{
        //No YAML extension is needed this way
        $contents = file_get_contents($file);
        foreach(["player", "random", "all"] as $label){
            self::assertSame(1, preg_match('/^  ' . $label . ': "([^"]*)"$/m', $contents, $m), "permission.$label is missing in $file");
            self::assertContains(PermissionParser::defaultFromString($m[1]), [PermissionParser::DEFAULT_TRUE, PermissionParser::DEFAULT_OP, PermissionParser::DEFAULT_NOT_OP, PermissionParser::DEFAULT_FALSE]);
        }
    }

    public function testEnglishIsAlwaysAvailable() : void{
        self::assertFileExists(dirname(__DIR__) . '/resources/lang/eng/config.yml');
    }
}
