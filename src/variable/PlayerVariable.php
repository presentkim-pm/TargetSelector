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

use kim\present\targetselector\selector\SelectorArguments;
use pocketmine\command\CommandSender;
use pocketmine\entity\Entity;

use function array_slice;
use function count;

/** @p : The nearest player in the world of the sender ("c" of them, or the farthest with a negative "c") */
class PlayerVariable extends EntitySelectorVariable{
    /** Label of target selector variable */
    public const LABEL = "player";

    /** Identifier of target selector variable */
    public const IDENTIFIER = "p";

    /** @return list<string> */
    protected function selectTargets(CommandSender $sender, SelectorArguments $arguments) : array{
        //Without a position and arguments, the sender itself is the nearest (e.g. the console)
        if(!$sender instanceof Entity && $arguments->isEmpty()){
            return [$sender->getName()];
        }

        $origin = $this->getOrigin($sender);
        if($origin === null){
            return [];
        }
        $players = [];
        foreach(self::getOnlinePlayers() as $player){
            if($player->getPosition()->world === $origin->world){
                $players[] = $player;
            }
        }
        $players = $this->filter($players, $arguments, $origin);
        $players = $this->sortByDistance($players, $origin, $arguments->isFarthestFirst());
        $names = $this->namesOf(array_slice($players, 0, $arguments->getLimit() ?? 1));
        if(count($names) === 0 && $arguments->isEmpty()){
            return [$sender->getName()];
        }
        return $names;
    }
}