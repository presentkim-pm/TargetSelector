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

use kim\present\targetselector\selector\InvalidSelectorArgumentException;
use kim\present\targetselector\selector\SelectorArguments;
use kim\present\targetselector\TargetSelector;
use pocketmine\command\CommandSender;

use function preg_match;
use function preg_replace_callback;

abstract class Variable{
    protected const PERMISSION_PREFIX = "targetselector.";

    /** Label of target selector variable */
    public const LABEL = "";

    /** Identifier of target selector variable */
    public const IDENTIFIER = "";

    /** @return string[] */
    public function parse(string $command, CommandSender $sender) : array{
        if($sender->hasPermission($this->getPermission())){
            try{
                return $this->onParse($command, $sender);
            }catch(InvalidSelectorArgumentException $e){
                //Run nothing, like a command with an invalid selector in vanilla
                $plugin = TargetSelector::getInstance();
                $reason = $plugin->translate($e->getMessageKey(), $e->getParams(), $sender);
                $plugin->sendError($sender, "targetselector.invalidSelector", [$this->toString(), $reason]);
                return [];
            }
        }

        //Filter out cases where not has permission
        return [$this->replaceIn($command, "PERMISSION_DENIED", -1)];
    }

    /** @return string[] */
    abstract protected function onParse(string $command, CommandSender $sender) : array;

    public function validate(string $command) : bool{
        return preg_match($this->getPattern(), $command) === 1;
    }

    /**
     * Returns the pattern that matches this variable with its arguments in brackets (if any, captured as group 1),
     * which must be followed by a whitespace or the end of the command.
     */
    public function getPattern() : string{
        return "/@" . static::IDENTIFIER . "(?:\\[([^\\]]*)\\])?(?=\s|$)/i";
    }

    /**
     * Returns the arguments of the first occurrence of this variable, which replaceIn() replaces first.
     *
     * @throws InvalidSelectorArgumentException
     */
    protected function getArguments(string $command) : SelectorArguments{
        if(preg_match($this->getPattern(), $command, $matches) !== 1){
            return SelectorArguments::parse("");
        }
        return SelectorArguments::parse($matches[1] ?? "");
    }

    /**
     * Replaces the occurrences of this variable (matched by getPattern(), so it can not leave a variable behind
     * that validate() accepts) with the given text.
     *
     * @param int $limit The maximum count of replacements, -1 for no limit
     */
    protected function replaceIn(string $command, string $replacement, int $limit = 1) : string{
        return preg_replace_callback($this->getPattern(), static fn() => $replacement, $command, $limit) ?? $command;
    }

    public function getPermission() : string{
        return self::PERMISSION_PREFIX . static::LABEL;
    }

    public function toString() : string{
        return "@" . static::IDENTIFIER;
    }
}