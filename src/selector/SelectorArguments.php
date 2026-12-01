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

namespace kim\present\targetselector\selector;

use Closure;
use pocketmine\entity\Entity;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\Position;

use function abs;
use function count;
use function in_array;
use function is_numeric;
use function str_contains;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function trim;

/**
 * The arguments of a target selector, the part in brackets after it (e.g. "@a[r=10,name=!Steve,c=3]").
 *
 * Supported arguments:
 * - r, rm : Maximum and minimum distance from the origin (same world only)
 * - c     : Maximum count of targets; a negative count picks the farthest ones first
 * - name  : Name of the target (player name, or name tag of other entities), "!" negates it
 * - type  : Entity type id ("zombie" is "minecraft:zombie"), "!" negates it
 * - m     : Game mode of the player ("survival", "s", "0", ...), "!" negates it
 * - tag   : Tag of the target, "!" negates it, "tag=" means no tags and "tag=!" means any tag
 */
final class SelectorArguments{
    private ?float $maxDistance = null;
    private ?float $minDistance = null;
    private ?int $count = null;

    /** @var array<string, list<array{string, bool}>> Filters by key, each a pair of value and whether negated */
    private array $filters = [];

    /** @var array<string, int> Count of each argument, for the duplicate check */
    private array $seen = [];

    /** @throws InvalidSelectorArgumentException */
    public static function parse(string $arguments) : self{
        $result = new self();
        if(trim($arguments) === ""){
            return $result;
        }

        foreach(self::split($arguments) as $argument){
            $pos = strpos($argument, "=");
            if($pos === false){
                throw new InvalidSelectorArgumentException("targetselector.argument.expected", [$argument]);
            }
            $key = strtolower(trim(substr($argument, 0, $pos)));
            $value = trim(substr($argument, $pos + 1));
            $result->add($key, $value);
        }
        return $result;
    }

    /**
     * Splits the arguments by the commas that are not in double quotes.
     *
     * @return list<string>
     * @throws InvalidSelectorArgumentException
     */
    private static function split(string $arguments) : array{
        $parts = [];
        $current = "";
        $quoted = false;
        for($i = 0, $length = strlen($arguments); $i < $length; ++$i){
            $char = $arguments[$i];
            if($char === "\""){
                $quoted = !$quoted;
            }elseif($char === "," && !$quoted){
                $parts[] = $current;
                $current = "";
                continue;
            }
            $current .= $char;
        }
        if($quoted){
            throw new InvalidSelectorArgumentException("targetselector.argument.unclosedQuote", [$arguments]);
        }
        $parts[] = $current;
        return $parts;
    }

    /** @throws InvalidSelectorArgumentException */
    private function add(string $key, string $value) : void{
        $this->seen[$key] = ($this->seen[$key] ?? 0) + 1;
        switch($key){
            case "r":
            case "rm":
                if($this->seen[$key] > 1){
                    throw new InvalidSelectorArgumentException("targetselector.argument.duplicate", [$key]);
                }
                if(!is_numeric($value) || (float) $value < 0){
                    throw new InvalidSelectorArgumentException("targetselector.argument.notNonNegative", [$key, $value]);
                }
                if($key === "r"){
                    $this->maxDistance = (float) $value;
                }else{
                    $this->minDistance = (float) $value;
                }
                return;
            case "c":
                if($this->seen[$key] > 1){
                    throw new InvalidSelectorArgumentException("targetselector.argument.duplicate", [$key]);
                }
                if(!is_numeric($value) || str_contains($value, ".") || (int) $value === 0){
                    throw new InvalidSelectorArgumentException("targetselector.argument.notNonZeroInteger", [$value]);
                }
                $this->count = (int) $value;
                return;
            case "name":
            case "type":
            case "m":
            case "tag":
                $negated = $value !== "" && $value[0] === "!";
                if($negated){
                    $value = trim(substr($value, 1));
                }
                $value = self::unquote($value);
                if($key === "type" && $value !== "" && !str_contains($value, ":")){
                    $value = "minecraft:$value";
                }
                if($key === "m" && GameMode::fromString($value) === null){
                    throw new InvalidSelectorArgumentException("targetselector.argument.unknownGameMode", [$value]);
                }
                if($key !== "tag" && $value === ""){
                    throw new InvalidSelectorArgumentException("targetselector.argument.needsValue", [$key]);
                }
                if($key !== "tag" && !$negated){
                    foreach($this->filters[$key] ?? [] as [, $otherNegated]){
                        if(!$otherNegated){
                            throw new InvalidSelectorArgumentException("targetselector.argument.onceExceptNegated", [$key]);
                        }
                    }
                }
                $this->filters[$key][] = [strtolower($value), $negated];
                return;
            default:
                throw new InvalidSelectorArgumentException("targetselector.argument.unknown", [$key]);
        }
    }

    private static function unquote(string $value) : string{
        if(strlen($value) >= 2 && $value[0] === "\"" && $value[strlen($value) - 1] === "\""){
            return substr($value, 1, -1);
        }
        return $value;
    }

    public function isEmpty() : bool{
        return count($this->seen) === 0;
    }

    public function getMaxDistance() : ?float{
        return $this->maxDistance;
    }

    public function getMinDistance() : ?float{
        return $this->minDistance;
    }

    public function hasDistance() : bool{
        return $this->maxDistance !== null || $this->minDistance !== null;
    }

    /** Returns the maximum count of targets (always positive), or null if not limited */
    public function getLimit() : ?int{
        return $this->count === null ? null : abs($this->count);
    }

    /** Returns whether the farthest targets should be picked first (negative count) */
    public function isFarthestFirst() : bool{
        return $this->count !== null && $this->count < 0;
    }

    /** Returns whether any argument needs an entity to be checked (everything except name and c) */
    public function needsEntity() : bool{
        foreach($this->seen as $key => $_){
            if($key !== "name" && $key !== "c"){
                return true;
            }
        }
        return false;
    }

    /** Checks the name filters only, for the targets that are not entities (e.g. the console) */
    public function matchesName(string $name) : bool{
        return self::check($this->filters["name"] ?? [], static fn(string $value) : bool => strtolower($name) === $value);
    }

    /**
     * Checks the filters of the given entity, except the distance (see matchesDistance()).
     *
     * @param Closure(Entity) : list<string> $tagProvider Returns the tags of the entity
     */
    public function matches(Entity $entity, Closure $tagProvider) : bool{
        $name = $entity instanceof Player ? $entity->getName() : $entity->getNameTag();
        if(!$this->matchesName($name)){
            return false;
        }

        $type = strtolower($entity::getNetworkTypeId());
        if(!self::check($this->filters["type"] ?? [], static fn(string $value) : bool => $type === $value)){
            return false;
        }

        if(isset($this->filters["m"])){
            if(!$entity instanceof Player){
                return false;
            }
            $gameMode = $entity->getGamemode();
            if(!self::check($this->filters["m"], static fn(string $value) : bool => GameMode::fromString($value) === $gameMode)){
                return false;
            }
        }

        if(isset($this->filters["tag"])){
            $tags = [];
            foreach($tagProvider($entity) as $tag){
                $tags[] = strtolower($tag);
            }
            foreach($this->filters["tag"] as [$value, $negated]){
                //"tag=" means no tags and "tag=!" means any tag
                $has = $value === "" ? count($tags) > 0 : in_array($value, $tags, true);
                if($value === "" ? $has !== $negated : $has === $negated){
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Checks the distance filters (r, rm) of the given position from the origin.
     * A position in another world than the origin never matches them.
     */
    public function matchesDistance(Position $position, ?Position $origin) : bool{
        if(!$this->hasDistance()){
            return true;
        }
        if($origin === null || $origin->world !== $position->world){
            return false;
        }
        $distance = $origin->distance($position);
        return ($this->maxDistance === null || $distance <= $this->maxDistance)
            && ($this->minDistance === null || $distance >= $this->minDistance);
    }

    /**
     * @param list<array{string, bool}> $filters
     * @param Closure(string) : bool    $matcher
     */
    private static function check(array $filters, Closure $matcher) : bool{
        foreach($filters as [$value, $negated]){
            if($matcher($value) === $negated){
                return false;
            }
        }
        return true;
    }
}
