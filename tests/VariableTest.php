<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\variable\AllVariable;
use kim\present\targetselector\variable\PlayerVariable;
use kim\present\targetselector\variable\RandomVariable;
use PHPUnit\Framework\Attributes\DataProvider;

final class VariableTest extends TargetSelectorTestCase{

    /** @return iterable<string, array{string, bool}> */
    public static function validateProvider() : iterable{
        yield "alone" => ["@a", true];
        yield "end of command" => ["say hi @a", true];
        yield "before a space" => ["tp @a 0 64 0", true];
        yield "upper case" => ["tp @A 0 64 0", true];
        yield "longer identifier" => ["say @all", false];
        yield "other identifier" => ["say @r", false];
        yield "no selector" => ["say hello", false];
    }

    #[DataProvider('validateProvider')]
    public function testValidate(string $command, bool $expected) : void{
        self::assertSame($expected, (new AllVariable())->validate($command));
    }

    public function testAllReplacesOneOccurrencePerPlayer() : void{
        $this->setOnlinePlayers(["Steve", "Alex"]);

        $results = (new AllVariable())->parse("give @a apple @a", $this->createSender("op", ["targetselector.all"]));

        self::assertSame(["give Steve apple @a", "give Alex apple @a"], $results);
    }

    public function testUpperCaseSelectorIsReplacedToo() : void{
        $this->setOnlinePlayers(["Steve"]);

        // The pattern is case-insensitive, so the replacement has to be too (otherwise parsing never ends)
        self::assertSame(["kick Steve"], (new RandomVariable())->parse("kick @R", $this->createSender("op", ["targetselector.random"])));
    }

    public function testRandomWithoutPlayersGivesNothing() : void{
        self::assertSame([], (new RandomVariable())->parse("kick @r", $this->createSender("op", ["targetselector.random"])));
    }

    public function testPlayerFallsBackToTheSender() : void{
        self::assertSame(["tell Console hi"], (new PlayerVariable())->parse("tell @p hi", $this->createSender("Console", ["targetselector.player"])));
    }

    public function testWithoutPermissionTheVariableIsReplaced() : void{
        $this->setOnlinePlayers(["Steve"]);

        $results = (new AllVariable())->parse("op @a and @A", $this->createSender("guest", []));

        self::assertSame(["op PERMISSION_DENIED and PERMISSION_DENIED"], $results);
    }

    public function testPermissionNames() : void{
        self::assertSame("targetselector.all", (new AllVariable())->getPermission());
        self::assertSame("targetselector.player", (new PlayerVariable())->getPermission());
        self::assertSame("targetselector.random", (new RandomVariable())->getPermission());
        self::assertSame("@p", (new PlayerVariable())->toString());
    }
}
