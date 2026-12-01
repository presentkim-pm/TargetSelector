<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

use kim\present\targetselector\TargetSelector;
use kim\present\targetselector\variable\EntitySelectorVariable;
use pocketmine\entity\Entity;
use pocketmine\player\GameMode;
use pocketmine\world\Position;
use pocketmine\world\sound\NoteSound;
use pocketmine\world\World;

/** The selectors with arguments, run through TargetSelector::parseCommand() */
final class SelectorTest extends TargetSelectorTestCase{

    private const ALL_PERMISSIONS = [
        "targetselector.player",
        "targetselector.random",
        "targetselector.all",
        "targetselector.self",
        "targetselector.entity"
    ];

    private World $world;
    private StubPlayer $me;

    protected function setUp() : void{
        parent::setUp();

        //"Me" at x=0, Steve at x=3, Alex at x=10 (creative), Bob in another world
        $this->world = $this->createWorld(new Position(100, 64, 0, null));
        $other = $this->createWorld();
        $this->me = StubPlayer::create("Me", self::at($this->world, 0), permissions: self::ALL_PERMISSIONS);
        $this->setOnlinePlayers([
            $this->me,
            StubPlayer::create("Steve", self::at($this->world, 3)),
            StubPlayer::create("Alex", self::at($this->world, 10), GameMode::CREATIVE),
            StubPlayer::create("Bob", self::at($other, 1))
        ]);
    }

    /** @return string[] */
    private function parse(string $command) : array{
        return $this->plugin->parseCommand($command, $this->me);
    }

    public function testAllWithoutArgumentsKeepsWorking() : void{
        self::assertSame(["kill Me", "kill Steve", "kill Alex", "kill Bob"], $this->parse("kill @a"));
    }

    public function testAllInRange() : void{
        self::assertSame(["kill Me", "kill Steve"], $this->parse("kill @a[r=5]"));
        self::assertSame(["kill Steve", "kill Alex"], $this->parse("kill @a[rm=1, r=20]"));
    }

    public function testAllByName() : void{
        self::assertSame(["kill Steve"], $this->parse("kill @a[name=steve]"));
        self::assertSame(["kill Me", "kill Alex", "kill Bob"], $this->parse("kill @a[name=!Steve]"));
    }

    public function testAllByGameMode() : void{
        self::assertSame(["kill Alex"], $this->parse("kill @a[m=creative]"));
    }

    public function testAllCountPicksTheNearestOrFarthest() : void{
        self::assertSame(["kill Me", "kill Steve"], $this->parse("kill @a[c=2]"));
        //Bob is in another world, so the farthest in this world is Alex
        self::assertSame(["kill Alex"], $this->parse("kill @a[c=-1]"));
    }

    public function testNearestPlayer() : void{
        self::assertSame(["tell Me hi"], $this->parse("tell @p hi"));
        self::assertSame(["tell Steve hi"], $this->parse("tell @p[name=!Me] hi"));
        self::assertSame(["tell Me hi", "tell Steve hi"], $this->parse("tell @p[c=2] hi"));
        self::assertSame(["tell Alex hi"], $this->parse("tell @p[c=-1] hi"));
        self::assertSame([], $this->parse("tell @p[name=Bob] hi"), "only the world of the sender");
    }

    public function testRandomCount() : void{
        $results = $this->parse("kill @r[c=2,name=!Me]");

        self::assertCount(2, $results);
        self::assertNotSame($results[0], $results[1]);
        self::assertSame(["kill Alex"], $this->parse("kill @r[m=creative]"));
    }

    public function testSelf() : void{
        self::assertSame(["kill Me"], $this->parse("kill @s"));
        self::assertSame(["kill Me"], $this->parse("kill @s[type=player,r=0]"));
        self::assertSame([], $this->parse("kill @s[m=creative]"));
    }

    public function testSelfFromConsole() : void{
        $console = $this->createSender("CONSOLE", self::ALL_PERMISSIONS);

        self::assertSame(["say CONSOLE"], $this->plugin->parseCommand("say @s", $console));
        self::assertSame(["say CONSOLE"], $this->plugin->parseCommand("say @s[name=console]", $console));
        self::assertSame([], $this->plugin->parseCommand("say @s[type=player]", $console));
    }

    public function testEntities() : void{
        $this->addEntities(
            $this->world,
            StubZombie::create(1, self::at($this->world, 2)),
            StubZombie::create(2, self::at($this->world, 50), "Boss")
        );

        self::assertSame(["kill 1", "kill 2"], $this->parse("kill @e[type=zombie]"));
        self::assertSame(["kill 2"], $this->parse("kill @e[name=boss]"));
        self::assertSame(["kill 1"], $this->parse("kill @e[type=!player,c=1]"));
    }

    public function testEntitiesSkipsRemovedOnes() : void{
        $zombie = StubZombie::create(1, self::at($this->world, 2));
        (new \ReflectionProperty(Entity::class, 'closed'))->setValue($zombie, true);
        $this->addEntities($this->world, $zombie);

        self::assertSame([], $this->parse("kill @e[type=zombie]"));
    }

    public function testConsoleMeasuresFromTheSpawnOfTheDefaultWorld() : void{
        $console = $this->createSender("CONSOLE", self::ALL_PERMISSIONS);

        //No default world, no origin
        self::assertSame([], $this->plugin->parseCommand("kill @a[r=200]", $console));

        $this->setDefaultWorld($this->world);
        self::assertSame(["kill Alex"], $this->plugin->parseCommand("kill @a[r=95]", $console));
        self::assertSame(["kill Alex"], $this->plugin->parseCommand("kill @p[name=!Nobody]", $console));
        self::assertSame(["kill CONSOLE"], $this->plugin->parseCommand("kill @p", $console), "unchanged without arguments");
    }

    public function testTags() : void{
        self::assertSame(["kill Me", "kill Steve", "kill Alex", "kill Bob"], $this->parse("kill @a[tag=]"));
        self::assertSame([], $this->parse("kill @a[tag=red]"), "no tags without a provider");

        EntitySelectorVariable::setTagProvider(
            static fn(Entity $entity) : array => $entity->getId() % 2 === 0 ? ["red"] : []
        );
        $expected = [];
        foreach(\pocketmine\Server::getInstance()->getOnlinePlayers() as $player){
            if($player->getId() % 2 === 0){
                $expected[] = "kill " . $player->getName();
            }
        }
        self::assertNotEmpty($expected);
        self::assertSame($expected, $this->parse("kill @a[tag=red]"));
    }

    public function testInvalidArgumentsRunNothing() : void{
        self::assertSame([], $this->parse("kill @a[r=far]"));
        self::assertCount(1, $this->me->messages);
        self::assertStringContainsString("'r' must be a non-negative number", $this->me->messages[0]);
    }

    public function testFailurePlaysErrorSoundToThePlayer() : void{
        self::assertSame([], $this->parse("kill @a[r=far]"));
        self::assertCount(1, $this->me->messages);
        self::assertStringContainsString("'r' must be a non-negative number", $this->me->messages[0]);
        self::assertCount(1, $this->sounds);
        self::assertInstanceOf(NoteSound::class, $this->sounds[0][0]);
        self::assertSame([$this->me], $this->sounds[0][1]);

        $this->sounds = [];
        $this->plugin->setMaxCommands(1);
        self::assertSame([], $this->parse("tp @a @a"));
        self::assertCount(1, $this->sounds);
    }

    public function testFailureWithoutFeedbackSoundIsSilent() : void{
        (new \ReflectionProperty(TargetSelector::class, 'feedbackSound'))->setValue($this->plugin, false);
        self::assertSame([], $this->parse("kill @a[r=far]"));
        self::assertCount(1, $this->me->messages);
        self::assertSame([], $this->sounds);
    }

    public function testDeniedSelectorIsReplacedWithItsArguments() : void{
        $guest = $this->createSender("guest", []);

        self::assertSame(["kill PERMISSION_DENIED"], $this->plugin->parseCommand("kill @e[type=zombie]", $guest));
    }

    public function testSelectorMustBeAWord() : void{
        self::assertSame(["say @a[r=5]x"], $this->parse("say @a[r=5]x"));
    }

    public function testMaxCommands() : void{
        //4 players, so "@a @a" is 16 commands
        $this->plugin->setMaxCommands(16);
        self::assertCount(16, $this->parse("tp @a @a"));

        $this->plugin->setMaxCommands(15);
        self::assertSame([], $this->parse("tp @a @a"));
        self::assertCount(1, $this->me->messages);
        self::assertStringContainsString("more than 15 times", $this->me->messages[0]);

        $this->plugin->setMaxCommands(0);
        self::assertCount(64, $this->parse("tp @a @a @a"));
    }
}
