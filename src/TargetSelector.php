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

namespace kim\present\targetselector;

use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\targetselector\listener\CommandEventListener;
use kim\present\targetselector\variable\AllVariable;
use kim\present\targetselector\variable\EntityVariable;
use kim\present\targetselector\variable\PlayerVariable;
use kim\present\targetselector\variable\RandomVariable;
use kim\present\targetselector\variable\SelfVariable;
use kim\present\targetselector\variable\Variable;
use pocketmine\command\CommandSender;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\permission\PermissionParser;
use pocketmine\permission\PermissionParserException;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;
use pocketmine\world\sound\NoteInstrument;
use pocketmine\world\sound\NoteSound;
use RuntimeException;

use function array_merge;
use function array_pop;
use function count;
use function fclose;
use function file_exists;
use function file_put_contents;
use function is_bool;
use function is_int;
use function is_string;
use function mkdir;
use function stream_get_contents;

use const PHP_INT_MAX;

final class TargetSelector extends PluginBase{
    use MultilingualPluginTrait;
    use SingletonTrait;

    /** Default maximum count of commands that one command can be expanded to */
    public const DEFAULT_MAX_COMMANDS = 100;

    /** Note of the sound that is played to a player when a selector fails */
    private const ERROR_SOUND_NOTE = 5;

    /** Permission defaults of the built-in variables, used when config.yml does not have them (older config files) */
    private const DEFAULT_PERMISSIONS = [
        PlayerVariable::LABEL => "true",
        RandomVariable::LABEL => "true",
        AllVariable::LABEL => "op",
        SelfVariable::LABEL => "true",
        EntityVariable::LABEL => "op"
    ];

    /** @var array<string, Variable> */
    private array $variables = [];

    private int $maxCommands = self::DEFAULT_MAX_COMMANDS;

    private bool $feedbackSound = true;

    protected function onLoad() : void{
        self::$instance = $this;
    }

    protected function onEnable() : void{
        //Load config file
        $this->reloadConfig();
        $config = $this->getConfig();

        //Register default variable
        foreach([new PlayerVariable(), new RandomVariable(), new AllVariable(), new SelfVariable(), new EntityVariable()] as $variable){
            $this->registerVariable($variable);
            $this->registerPermission(
                $variable,
                $config->getNested("permission." . $variable::LABEL) ?? self::DEFAULT_PERMISSIONS[$variable::LABEL]
            );
        }

        $maxCommands = $config->get("max-commands", self::DEFAULT_MAX_COMMANDS);
        if(!is_int($maxCommands)){
            $this->getLogger()->warning("Invalid max-commands in config.yml, using " . self::DEFAULT_MAX_COMMANDS);
            $maxCommands = self::DEFAULT_MAX_COMMANDS;
        }
        $this->setMaxCommands($maxCommands);

        $feedbackSound = $config->get("feedback-sound", true);
        if(!is_bool($feedbackSound)){
            $this->getLogger()->warning("Invalid feedback-sound in config.yml, using true");
            $feedbackSound = true;
        }
        $this->feedbackSound = $feedbackSound;

        //Register event listeners
        $this->getServer()->getPluginManager()->registerEvents(new CommandEventListener($this), $this);
    }

    /**
     * Registers the permission of the given variable, which is granted by default as the given value says.
     * The value is one of PermissionParser's default names ("true", "false", "op", "notop" and their aliases).
     * Anything else falls back to "op".
     */
    public function registerPermission(Variable $variable, mixed $default) : void{
        $permManager = PermissionManager::getInstance();
        $operatorPermission = $permManager->getPermission(DefaultPermissions::ROOT_OPERATOR);
        $userPermission = $permManager->getPermission(DefaultPermissions::ROOT_USER);
        if($operatorPermission === null || $userPermission === null){
            throw new RuntimeException("Default permissions not found");
        }

        $permissionName = $variable->getPermission();
        //Remove the previous registration (if any), so that the permission is not granted twice
        $permManager->removePermission($permissionName);
        $operatorPermission->removeChild($permissionName);
        $userPermission->removeChild($permissionName);

        try{
            if(!is_string($default) && !is_bool($default)){
                throw new PermissionParserException("Not a string");
            }
            $default = PermissionParser::defaultFromString($default);
        }catch(PermissionParserException){
            $this->getLogger()->warning("Invalid permission default for @" . $variable::IDENTIFIER . " in config.yml, using 'op'");
            $default = PermissionParser::DEFAULT_OP;
        }
        DefaultPermissions::registerPermission(
            new Permission($permissionName, "Target Selector - @" . $variable::IDENTIFIER),
            match ($default) {
                PermissionParser::DEFAULT_TRUE, PermissionParser::DEFAULT_NOT_OP => [$userPermission],
                PermissionParser::DEFAULT_OP => [$operatorPermission],
                default => []
            },
            $default === PermissionParser::DEFAULT_NOT_OP ? [$operatorPermission] : []
        );
    }

    /** Returns the maximum count of commands that one command can be expanded to, 0 or less for no limit */
    public function getMaxCommands() : int{
        return $this->maxCommands;
    }

    public function setMaxCommands(int $maxCommands) : void{
        $this->maxCommands = $maxCommands;
    }

    /**
     * Tells the sender that a selector failed, in the language of the sender, and plays an error sound to a player.
     *
     * @param array<string|\Stringable|int|float> $params
     */
    public function sendError(CommandSender $sender, string $messageKey, array $params = []) : void{
        $sender->sendMessage($this->translate($messageKey, $params, $sender));
        if($this->feedbackSound && $sender instanceof Player){
            $sender->getWorld()->addSound(
                $sender->getPosition(),
                new NoteSound(NoteInstrument::DIDGERIDOO, self::ERROR_SOUND_NOTE),
                [$sender]
            );
        }
    }

    /** @return array<string, Variable> */
    public function getVariables() : array{
        return $this->variables;
    }

    public function registerVariable(Variable $variable, bool $replace = false) : bool{
        $identifier = $variable::IDENTIFIER;
        if(isset($this->variables[$identifier]) && !$replace){
            return false;
        }
        $this->variables[$identifier] = $variable;
        return true;
    }

    public function unregisterVariable(string $identifier) : bool{
        if(isset($this->variables[$identifier])){
            unset($this->variables[$identifier]);
            return true;
        }
        return false;
    }

    /** @Override for multilingual support of the config file */
    public function saveDefaultConfig() : bool{
        $dataFolder = $this->getDataFolder();
        $configFile = "{$dataFolder}config.yml";
        if(file_exists($configFile)){
            return false;
        }

        $resource = $this->getResource("lang/{$this->getServer()->getLanguage()->getLang()}/config.yml")
            ?? $this->getResource("lang/eng/config.yml")
            ?? throw new RuntimeException("Default config file not found in the plugin resources");
        try{
            $contents = stream_get_contents($resource);
        }finally{
            fclose($resource);
        }
        if($contents === false || $contents === ""){
            return false;
        }

        if(!file_exists($dataFolder)){
            mkdir($dataFolder, 0755, true);
        }
        return file_put_contents($configFile, $contents) !== false;
    }

    /**
     * Expands the target selectors in the command, one command for each combination of the targets.
     * If the command would be expanded to more than getMaxCommands() commands, nothing is returned
     * and the sender is told so.
     *
     * @return string[]
     */
    public function parseCommand(string $command, CommandSender $sender) : array{
        $remaining = $this->maxCommands > 0 ? $this->maxCommands : PHP_INT_MAX;
        $results = $this->expand($command, $sender, $remaining);
        if($results === null){
            $this->sendError($sender, "targetselector.tooManyTargets", [$this->maxCommands]);
            return [];
        }
        return $results;
    }

    /**
     * @param int $remaining The count of commands that can still be made, shared by the whole expansion
     *
     * @return string[]|null null if the expansion makes more commands than allowed
     */
    private function expand(string $command, CommandSender $sender, int &$remaining) : ?array{
        foreach($this->variables as $variable){
            if(!$variable->validate($command)){
                continue;
            }
            $results = $variable->parse($command, $sender);
            if(count($results) === 1){
                return $this->expand(array_pop($results), $sender, $remaining);
            }

            $allResult = [];
            foreach($results as $result){
                $expanded = $this->expand($result, $sender, $remaining);
                if($expanded === null){
                    return null;
                }
                //array_merge, because the union operator would drop the results with the same list index
                $allResult = array_merge($allResult, $expanded);
            }
            return $allResult;
        }

        //A command without selectors is one of the results
        return --$remaining < 0 ? null : [$command];
    }
}