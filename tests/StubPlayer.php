<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use pocketmine\player\Player;

/**
 * A Player that was never constructed (no server, world or network needed), which only knows its name.
 */
final class StubPlayer extends Player{

    public static function create(string $name) : self{
        $player = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Player::class, 'username'))->setValue($player, $name);
        return $player;
    }

    public function __destruct(){
        //Nothing was initialized, so the regular destructor (which closes the entity) must not run
    }
}
