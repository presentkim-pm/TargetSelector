<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\TargetSelector;
use kim\present\targetselector\variable\AllVariable;
use kim\present\targetselector\variable\PlayerVariable;
use kim\present\targetselector\variable\RandomVariable;
use PHPUnit\Framework\TestCase;
use pocketmine\command\CommandSender;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\plugin\PluginLogger;
use pocketmine\Server;

/** Provides a server instance whose only content is the online players, and a plugin that was never enabled. */
abstract class TargetSelectorTestCase extends TestCase{

    protected TargetSelector $plugin;

    /** @var string[] */
    protected array $warnings = [];

    protected function setUp() : void{
        parent::setUp();

        $serverClass = new \ReflectionClass(Server::class);
        $property = $serverClass->getProperty('instance');
        if($property->getValue() === null){
            $property->setValue(null, $serverClass->newInstanceWithoutConstructor());
        }
        $this->setOnlinePlayers([]);

        if(PermissionManager::getInstance()->getPermission(DefaultPermissions::ROOT_OPERATOR) === null){
            DefaultPermissions::registerCorePermissions();
        }

        $this->warnings = [];
        $logger = $this->createStub(PluginLogger::class);
        $logger->method('warning')->willReturnCallback(function(string $message) : void{
            $this->warnings[] = $message;
        });
        $this->plugin = (new \ReflectionClass(TargetSelector::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(\pocketmine\plugin\PluginBase::class, 'logger'))->setValue($this->plugin, $logger);
        foreach([new PlayerVariable(), new RandomVariable(), new AllVariable()] as $variable){
            $this->plugin->registerVariable($variable);
        }
    }

    /** @param string[] $names */
    protected function setOnlinePlayers(array $names) : void{
        $players = [];
        foreach($names as $i => $name){
            $players["uuid$i"] = StubPlayer::create($name);
        }
        (new \ReflectionProperty(Server::class, 'playerList'))->setValue(Server::getInstance(), $players);
    }

    /** @param string[] $permissions */
    protected function createSender(string $name, array $permissions) : CommandSender{
        $sender = $this->createStub(CommandSender::class);
        $sender->method('getName')->willReturn($name);
        $sender->method('hasPermission')->willReturnCallback(
            static fn(\pocketmine\permission\Permission|string $permission) : bool => in_array($permission instanceof \pocketmine\permission\Permission ? $permission->getName() : $permission, $permissions, true)
        );
        return $sender;
    }
}
