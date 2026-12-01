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

use function array_slice;
use function shuffle;

/** @r : Random online players (one, or "c" of them) */
class RandomVariable extends EntitySelectorVariable{
    /** Label of target selector variable */
    public const LABEL = "random";

    /** Identifier of target selector variable */
    public const IDENTIFIER = "r";

    /** @return list<string> */
    protected function selectTargets(CommandSender $sender, SelectorArguments $arguments) : array{
        $origin = $arguments->hasDistance() ? $this->getOrigin($sender) : null;
        $players = $this->filter(self::getOnlinePlayers(), $arguments, $origin);
        shuffle($players);
        return $this->namesOf(array_slice($players, 0, $arguments->getLimit() ?? 1));
    }
}