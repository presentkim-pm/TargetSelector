<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use pocketmine\entity\Location;
use pocketmine\permission\Permission;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\lang\Translatable;

/**
 * A Player that was never constructed (no server, world or network needed), which only knows its name,
 * and optionally its location, game mode and permissions. It records the messages sent to it.
 */
final class StubPlayer extends Player{
    /** @var string[] */
    private array $grantedPermissions = [];

    /** @var string[] */
    public array $messages = [];

    private static int $nextId = 1000;

    /** @param string[] $permissions */
    public static function create(
        string $name,
        ?Location $location = null,
        GameMode $gameMode = GameMode::SURVIVAL,
        array $permissions = []
    ) : self{
        $player = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Player::class, 'username'))->setValue($player, $name);
        (new \ReflectionProperty(\pocketmine\entity\Entity::class, 'id'))->setValue($player, self::$nextId++);
        (new \ReflectionProperty(Player::class, 'gamemode'))->setValue($player, $gameMode);
        if($location !== null){
            (new \ReflectionProperty(\pocketmine\entity\Entity::class, 'location'))->setValue($player, $location);
        }
        $player->grantedPermissions = $permissions;
        return $player;
    }

    public function hasPermission(Permission|string $name) : bool{
        return in_array($name instanceof Permission ? $name->getName() : $name, $this->grantedPermissions, true);
    }

    public function sendMessage(Translatable|string $message) : void{
        $this->messages[] = $message instanceof Translatable ? $message->getText() : $message;
    }

    public function __destruct(){
        //Nothing was initialized, so the regular destructor (which closes the entity) must not run
    }
}
