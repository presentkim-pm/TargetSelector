<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpIllegalPsrClassPathInspection
 * @noinspection PhpDocSignatureInspection
 * @noinspection SpellCheckingInspection
 * @noinspection PhpUnusedParameterInspection
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\targetselector\variable;

use Closure;
use kim\present\targetselector\selector\SelectorArguments;
use pocketmine\command\CommandSender;
use pocketmine\entity\Entity;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\Position;

use function array_keys;
use function array_slice;
use function array_values;
use function usort;

use const INF;

/**
 * A variable that selects entities, filtered by the selector arguments (see SelectorArguments).
 * Each selected entity makes one command, with the variable replaced by the entity's name (see getTargetName()).
 */
abstract class EntitySelectorVariable extends Variable{
    /** @var (Closure(Entity) : list<string>)|null */
    private static ?Closure $tagProvider = null;

    /**
     * Sets the function that returns the tags of an entity, for the "tag" argument.
     * PocketMine-MP has no entity tags itself, so without a provider every entity has no tags.
     *
     * @param (Closure(Entity) : list<string>)|null $tagProvider
     */
    public static function setTagProvider(?Closure $tagProvider) : void{
        self::$tagProvider = $tagProvider;
    }

    /** @return list<string> */
    public static function getTags(Entity $entity) : array{
        return self::$tagProvider === null ? [] : (self::$tagProvider)($entity);
    }

    /** @return string[] */
    protected function onParse(string $command, CommandSender $sender) : array{
        $results = [];
        foreach($this->selectTargets($sender, $this->getArguments($command)) as $target){
            $results[] = $this->replaceIn($command, $target);
        }
        return $results;
    }

    /**
     * Returns the names to replace this variable with, one command each.
     *
     * @return list<string>
     */
    abstract protected function selectTargets(CommandSender $sender, SelectorArguments $arguments) : array;

    /**
     * Returns the position the distances are measured from: the position of the sender if it is an entity,
     * otherwise the spawn of the default world (null if there is no default world).
     */
    protected function getOrigin(CommandSender $sender) : ?Position{
        if($sender instanceof Entity){
            return $sender->getPosition();
        }
        return Server::getInstance()->getWorldManager()->getDefaultWorld()?->getSpawnLocation();
    }

    /** Returns whether the arguments need the origin (distance or count), so that it is only looked up then */
    protected function needsOrigin(SelectorArguments $arguments) : bool{
        return $arguments->hasDistance() || $arguments->getLimit() !== null;
    }

    /**
     * Returns the entities that match the arguments, except the count.
     *
     * @param iterable<Entity> $candidates
     *
     * @return list<Entity>
     */
    protected function filter(iterable $candidates, SelectorArguments $arguments, ?Position $origin) : array{
        $tagProvider = static fn(Entity $entity) : array => self::getTags($entity);
        $results = [];
        foreach($candidates as $entity){
            if($entity->isClosed() || $entity->isFlaggedForDespawn()){
                continue;
            }
            if(
                (!$arguments->hasDistance() || $arguments->matchesDistance($entity->getPosition(), $origin))
                && $arguments->matches($entity, $tagProvider)
            ){
                $results[] = $entity;
            }
        }
        return $results;
    }

    /**
     * Sorts the entities by the distance from the origin (nearest first, or farthest first).
     * The entities in other worlds than the origin are always last, in the given order.
     *
     * @param list<Entity> $entities
     *
     * @return list<Entity>
     */
    protected function sortByDistance(array $entities, ?Position $origin, bool $farthestFirst = false) : array{
        if($origin === null){
            return $entities;
        }
        $distances = [];
        foreach($entities as $i => $entity){
            $position = $entity->getPosition();
            $distance = $position->world === $origin->world ? $origin->distanceSquared($position) : INF;
            $distances[$i] = [$distance === INF ? 1 : 0, $farthestFirst ? -$distance : $distance, $i];
        }
        $keys = array_keys($entities);
        usort($keys, static fn(int $a, int $b) : int => $distances[$a] <=> $distances[$b]);
        $sorted = [];
        foreach($keys as $key){
            $sorted[] = $entities[$key];
        }
        return $sorted;
    }

    /**
     * Returns the first "c" entities (all if not given), picked by the distance from the origin.
     *
     * @param list<Entity> $entities
     *
     * @return list<Entity>
     */
    protected function limit(array $entities, SelectorArguments $arguments, ?Position $origin) : array{
        $limit = $arguments->getLimit();
        if($limit === null){
            return $entities;
        }
        return array_slice($this->sortByDistance($entities, $origin, $arguments->isFarthestFirst()), 0, $limit);
    }

    /**
     * Returns the text that replaces this variable for the given entity: the name of a player,
     * or the runtime id of other entities (as commands only know player names).
     */
    protected function getTargetName(Entity $entity) : string{
        return $entity instanceof Player ? $entity->getName() : (string) $entity->getId();
    }

    /**
     * @param list<Entity> $entities
     *
     * @return list<string>
     */
    protected function namesOf(array $entities) : array{
        $names = [];
        foreach($entities as $entity){
            $names[] = $this->getTargetName($entity);
        }
        return $names;
    }

    /** @return list<Player> */
    protected static function getOnlinePlayers() : array{
        return array_values(Server::getInstance()->getOnlinePlayers());
    }
}
