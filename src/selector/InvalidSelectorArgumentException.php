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

use InvalidArgumentException;

/**
 * Thrown when the arguments of a target selector (the part in brackets, e.g. "[r=10]") are not valid.
 * The reason is a message key of the plugin's locale files with its parameters, so that it can be translated
 * for the sender. getMessage() is the message key.
 */
final class InvalidSelectorArgumentException extends InvalidArgumentException{

    /**
     * @param string       $messageKey Key of the reason in the locale files
     * @param list<string> $params     Parameters of the reason
     */
    public function __construct(private readonly string $messageKey, private readonly array $params = []){
        parent::__construct($messageKey);
    }

    public function getMessageKey() : string{
        return $this->messageKey;
    }

    /** @return list<string> */
    public function getParams() : array{
        return $this->params;
    }
}
