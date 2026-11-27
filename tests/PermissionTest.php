<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\variable\AllVariable;
use PHPUnit\Framework\Attributes\DataProvider;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\PermissionManager;

final class PermissionTest extends TargetSelectorTestCase{

    /** @return iterable<string, array{mixed, bool, bool, bool}> user child, operator child, warned */
    public static function defaultProvider() : iterable{
        //operators get the user permissions through the user group, so no direct child is needed
        yield "true" => ["true", true, false, false];
        yield "true as bool" => [true, true, false, false];
        yield "op" => ["op", false, true, false];
        yield "notop" => ["notop", true, false, false];
        yield "false" => ["false", false, false, false];
        yield "unknown name" => ["everyone", false, true, true];
        yield "not a string" => [123, false, true, true];
    }

    #[DataProvider('defaultProvider')]
    public function testDefaultValue(mixed $default, bool $user, bool $operator, bool $warned) : void{
        $this->plugin->registerPermission(new AllVariable(), $default);

        $manager = PermissionManager::getInstance();
        self::assertNotNull($manager->getPermission("targetselector.all"));
        $userChildren = $manager->getPermission(DefaultPermissions::ROOT_USER)->getChildren();
        $operatorChildren = $manager->getPermission(DefaultPermissions::ROOT_OPERATOR)->getChildren();
        self::assertSame($user, $userChildren["targetselector.all"] ?? false);
        self::assertSame($operator, $operatorChildren["targetselector.all"] ?? false);
        self::assertCount($warned ? 1 : 0, $this->warnings);
    }

    public function testRegisteringTwiceReplacesTheFirst() : void{
        $this->plugin->registerPermission(new AllVariable(), "true");
        $this->plugin->registerPermission(new AllVariable(), "op");

        $manager = PermissionManager::getInstance();
        self::assertArrayNotHasKey("targetselector.all", $manager->getPermission(DefaultPermissions::ROOT_USER)->getChildren());
        self::assertTrue($manager->getPermission(DefaultPermissions::ROOT_OPERATOR)->getChildren()["targetselector.all"]);
    }
}
