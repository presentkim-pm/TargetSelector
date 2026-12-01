<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\selector\InvalidSelectorArgumentException;
use kim\present\targetselector\selector\SelectorArguments;
use PHPUnit\Framework\Attributes\DataProvider;
use pocketmine\player\GameMode;

final class SelectorArgumentsTest extends TargetSelectorTestCase{

    public function testEmpty() : void{
        self::assertTrue(SelectorArguments::parse("")->isEmpty());
        self::assertTrue(SelectorArguments::parse("  ")->isEmpty());
        self::assertFalse(SelectorArguments::parse("c=1")->isEmpty());
    }

    public function testDistanceAndCount() : void{
        $arguments = SelectorArguments::parse(" r = 10 , rm=2.5, c=-3");

        self::assertSame(10.0, $arguments->getMaxDistance());
        self::assertSame(2.5, $arguments->getMinDistance());
        self::assertSame(3, $arguments->getLimit());
        self::assertTrue($arguments->isFarthestFirst());
        self::assertTrue($arguments->needsEntity());
    }

    public function testNameOnlyDoesNotNeedAnEntity() : void{
        $arguments = SelectorArguments::parse("name=Steve,c=1");

        self::assertFalse($arguments->needsEntity());
        self::assertTrue($arguments->matchesName("steve"));
        self::assertFalse($arguments->matchesName("Alex"));
    }

    public function testNegatedAndQuotedNames() : void{
        $arguments = SelectorArguments::parse('name=!Steve,name=!"Big, Alex"');

        self::assertFalse($arguments->matchesName("Steve"));
        self::assertFalse($arguments->matchesName("Big, Alex"));
        self::assertTrue($arguments->matchesName("Bob"));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidProvider() : iterable{
        yield "unknown key" => ["x=1"];
        yield "no value separator" => ["r"];
        yield "negative distance" => ["r=-1"];
        yield "not a number" => ["r=far"];
        yield "zero count" => ["c=0"];
        yield "fractional count" => ["c=1.5"];
        yield "duplicate distance" => ["r=1,r=2"];
        yield "two positive names" => ["name=Steve,name=Alex"];
        yield "empty name" => ["name="];
        yield "unknown game mode" => ["m=hardcore"];
        yield "unclosed quote" => ['name="Steve'];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $arguments) : void{
        $this->expectException(InvalidSelectorArgumentException::class);
        SelectorArguments::parse($arguments);
    }

    public function testEntityFilters() : void{
        $world = $this->createWorld();
        $steve = StubPlayer::create("Steve", self::at($world, 0), GameMode::CREATIVE);
        $zombie = StubZombie::create(1, self::at($world, 0), "Bob");
        $tags = static fn() : array => ["red"];

        self::assertTrue(SelectorArguments::parse("type=player,m=c")->matches($steve, $tags));
        self::assertFalse(SelectorArguments::parse("type=!minecraft:player")->matches($steve, $tags));
        self::assertFalse(SelectorArguments::parse("m=!creative")->matches($steve, $tags));
        self::assertFalse(SelectorArguments::parse("m=creative")->matches($zombie, $tags));
        self::assertTrue(SelectorArguments::parse("type=zombie,name=bob")->matches($zombie, $tags));
    }

    /** @return iterable<string, array{string, list<string>, bool}> */
    public static function tagProvider() : iterable{
        yield "has the tag" => ["tag=red", ["Red"], true];
        yield "lacks the tag" => ["tag=red", ["blue"], false];
        yield "negated" => ["tag=!red", ["red"], false];
        yield "all tags" => ["tag=red,tag=blue", ["red", "blue"], true];
        yield "no tags wanted" => ["tag=", [], true];
        yield "no tags wanted, has one" => ["tag=", ["red"], false];
        yield "any tag wanted" => ["tag=!", ["red"], true];
        yield "any tag wanted, has none" => ["tag=!", [], false];
    }

    /** @param list<string> $tags */
    #[DataProvider('tagProvider')]
    public function testTags(string $arguments, array $tags, bool $expected) : void{
        $steve = StubPlayer::create("Steve");

        self::assertSame($expected, SelectorArguments::parse($arguments)->matches($steve, static fn() : array => $tags));
    }

    public function testDistance() : void{
        $world = $this->createWorld();
        $other = $this->createWorld();
        $origin = self::at($world, 0);
        $arguments = SelectorArguments::parse("rm=2,r=5");

        self::assertFalse($arguments->matchesDistance(self::at($world, 1), $origin));
        self::assertTrue($arguments->matchesDistance(self::at($world, 2), $origin));
        self::assertTrue($arguments->matchesDistance(self::at($world, 5), $origin));
        self::assertFalse($arguments->matchesDistance(self::at($world, 6), $origin));
        self::assertFalse($arguments->matchesDistance(self::at($other, 3), $origin), "other world");
        self::assertFalse($arguments->matchesDistance(self::at($world, 3), null), "no origin");
        self::assertTrue(SelectorArguments::parse("")->matchesDistance(self::at($other, 3), null));
    }
}
