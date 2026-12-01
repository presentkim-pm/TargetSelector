<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\TargetSelector;
use kim\present\targetselector\variable\AllVariable;
use kim\present\targetselector\variable\EntitySelectorVariable;
use kim\present\targetselector\variable\EntityVariable;
use kim\present\targetselector\variable\PlayerVariable;
use kim\present\targetselector\variable\RandomVariable;
use kim\present\targetselector\variable\SelfVariable;
use PHPUnit\Framework\TestCase;
use pocketmine\command\CommandSender;
use pocketmine\entity\Entity;
use pocketmine\entity\Location;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\plugin\PluginLogger;
use pocketmine\Server;
use pocketmine\math\Vector3;
use pocketmine\world\Position;
use pocketmine\world\sound\Sound;
use pocketmine\world\World;
use pocketmine\world\WorldManager;

/** Provides a server instance whose only content is the online players, and a plugin that was never enabled. */
abstract class TargetSelectorTestCase extends TestCase{

    protected TargetSelector $plugin;

    /** @var string[] */
    protected array $warnings = [];

    /** @var string[] Messages sent to the senders made by createSender() */
    protected array $messages = [];

    /** @var array<int, array{Sound, Player[]|null}> Sounds played in the worlds made by createWorld() */
    protected array $sounds = [];

    /** @var World[] */
    private array $worlds = [];
    private ?World $defaultWorld = null;

    /** @var array<int, array<int, Entity>> */
    private array $worldEntities = [];

    protected function setUp() : void{
        parent::setUp();

        $serverClass = new \ReflectionClass(Server::class);
        $property = $serverClass->getProperty('instance');
        if($property->getValue() === null){
            $property->setValue(null, $serverClass->newInstanceWithoutConstructor());
        }
        $this->worlds = [];
        $this->worldEntities = [];
        $this->defaultWorld = null;
        $this->updateWorldManager();
        $this->setOnlinePlayers([]);
        EntitySelectorVariable::setTagProvider(null);
        $this->messages = [];
        $this->sounds = [];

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
        (new \ReflectionProperty(TargetSelector::class, 'instance'))->setValue(null, $this->plugin);
        $languages = [];
        foreach(["eng", "kor"] as $locale){
            $languages[$locale] = \kim\present\libmultilingual\Language::fromFile(
                dirname(__DIR__) . "/resources/locale/$locale.ini",
                $locale
            );
        }
        (new \ReflectionProperty(TargetSelector::class, 'translator'))->setValue(
            $this->plugin,
            new \kim\present\libmultilingual\Translator($languages)
        );
        foreach([new PlayerVariable(), new RandomVariable(), new AllVariable(), new SelfVariable(), new EntityVariable()] as $variable){
            $this->plugin->registerVariable($variable);
        }
    }

    protected function tearDown() : void{
        EntitySelectorVariable::setTagProvider(null);
        (new \ReflectionProperty(TargetSelector::class, 'instance'))->setValue(null, null);
        parent::tearDown();
    }

    /** @param (string|Player)[] $players Names or players */
    protected function setOnlinePlayers(array $names) : void{
        $players = [];
        foreach($names as $i => $name){
            $players["uuid$i"] = $name instanceof Player ? $name : StubPlayer::create($name);
        }
        (new \ReflectionProperty(Server::class, 'playerList'))->setValue(Server::getInstance(), $players);
    }

    /** @param string[] $permissions */
    protected function createSender(string $name, array $permissions) : CommandSender{
        $sender = $this->createStub(CommandSender::class);
        $sender->method('getName')->willReturn($name);
        $sender->method('sendMessage')->willReturnCallback(function(\pocketmine\lang\Translatable|string $message) : void{
            $this->messages[] = $message instanceof \pocketmine\lang\Translatable ? $message->getText() : $message;
        });
        $sender->method('hasPermission')->willReturnCallback(
            static fn(\pocketmine\permission\Permission|string $permission) : bool => in_array($permission instanceof \pocketmine\permission\Permission ? $permission->getName() : $permission, $permissions, true)
        );
        return $sender;
    }

    /** Creates a loaded world, which is added to the world manager (see addEntities() to fill it) */
    protected function createWorld(?Position $spawn = null) : World{
        $world = $this->createStub(World::class);
        $world->method('isLoaded')->willReturn(true);
        $world->method('addSound')->willReturnCallback(function(Vector3 $pos, Sound $sound, ?array $players = null) : void{
            $this->sounds[] = [$sound, $players];
        });
        $world->method('getEntities')->willReturnCallback(
            fn() : array => $this->worldEntities[spl_object_id($world)] ?? []
        );
        if($spawn !== null){
            $world->method('getSpawnLocation')->willReturnCallback(
                static fn() : Position => new Position($spawn->x, $spawn->y, $spawn->z, $world)
            );
        }
        $this->worlds[] = $world;
        $this->updateWorldManager();
        return $world;
    }

    protected function addEntities(World $world, Entity ...$entities) : void{
        foreach($entities as $entity){
            $this->worldEntities[spl_object_id($world)][$entity->getId()] = $entity;
        }
    }

    /** Sets the default world, whose spawn is the origin of the senders that are not entities */
    protected function setDefaultWorld(?World $world) : void{
        $this->defaultWorld = $world;
        $this->updateWorldManager();
    }

    protected static function at(World $world, float $x, float $y = 64, float $z = 0) : Location{
        return new Location($x, $y, $z, $world, 0, 0);
    }

    private function updateWorldManager() : void{
        $manager = (new \ReflectionClass(WorldManager::class))->newInstanceWithoutConstructor();
        $worlds = [];
        foreach($this->worlds as $i => $world){
            $worlds[$i] = $world;
        }
        (new \ReflectionProperty(WorldManager::class, 'worlds'))->setValue($manager, $worlds);
        (new \ReflectionProperty(WorldManager::class, 'defaultWorld'))->setValue($manager, $this->defaultWorld);
        (new \ReflectionProperty(Server::class, 'worldManager'))->setValue(Server::getInstance(), $manager);
    }
}
