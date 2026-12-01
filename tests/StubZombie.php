<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use pocketmine\entity\Entity;
use pocketmine\entity\Location;
use pocketmine\entity\Zombie;

/** A Zombie that was never constructed, which only knows its runtime id, location and name tag. */
final class StubZombie extends Zombie{

    public static function create(int $id, Location $location, string $nameTag = "") : self{
        $zombie = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Entity::class, 'id'))->setValue($zombie, $id);
        (new \ReflectionProperty(Entity::class, 'location'))->setValue($zombie, $location);
        (new \ReflectionProperty(Entity::class, 'nameTag'))->setValue($zombie, $nameTag);
        return $zombie;
    }

    public function __destruct(){
        //Nothing was initialized, so the regular destructor (which closes the entity) must not run
    }
}
