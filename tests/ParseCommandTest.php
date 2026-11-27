<?php

declare(strict_types=1);

namespace kim\present\targetselector\tests;

final class ParseCommandTest extends TargetSelectorTestCase{

    private const ALL_PERMISSIONS = ["targetselector.player", "targetselector.random", "targetselector.all"];

    public function testPlainCommandIsKept() : void{
        self::assertSame(["say hello"], $this->plugin->parseCommand("say hello", $this->createSender("op", self::ALL_PERMISSIONS)));
    }

    public function testAllGivesOneCommandPerPlayer() : void{
        $this->setOnlinePlayers(["Steve", "Alex", "Bob"]);

        $results = $this->plugin->parseCommand("give @a apple", $this->createSender("op", self::ALL_PERMISSIONS));

        self::assertSame(["give Steve apple", "give Alex apple", "give Bob apple"], $results);
    }

    public function testTwoSelectorsMakeEveryCombination() : void{
        $this->setOnlinePlayers(["Steve", "Alex"]);

        $results = $this->plugin->parseCommand("tp @a @a", $this->createSender("op", self::ALL_PERMISSIONS));

        self::assertSame(["tp Steve Steve", "tp Steve Alex", "tp Alex Steve", "tp Alex Alex"], $results);
    }

    public function testSingleResultsAreResolvedFurther() : void{
        $this->setOnlinePlayers(["Steve"]);

        $results = $this->plugin->parseCommand("tp @r @p", $this->createSender("op", self::ALL_PERMISSIONS));

        self::assertSame(["tp Steve op"], $results);
    }

    public function testUpperCaseSelectorTerminates() : void{
        $this->setOnlinePlayers(["Steve", "Alex"]);

        $results = $this->plugin->parseCommand("say @A @P", $this->createSender("op", self::ALL_PERMISSIONS));

        self::assertSame(["say Steve op", "say Alex op"], $results);
    }

    public function testDeniedSelectorTerminates() : void{
        $results = $this->plugin->parseCommand("kill @A", $this->createSender("guest", []));

        self::assertSame(["kill PERMISSION_DENIED"], $results);
    }

    public function testVariableRegistration() : void{
        self::assertCount(3, $this->plugin->getVariables());
        self::assertFalse($this->plugin->registerVariable(new \kim\present\targetselector\variable\AllVariable()));
        self::assertTrue($this->plugin->registerVariable(new \kim\present\targetselector\variable\AllVariable(), true));
        self::assertTrue($this->plugin->unregisterVariable("a"));
        self::assertFalse($this->plugin->unregisterVariable("a"));
        self::assertSame(["kill @a"], $this->plugin->parseCommand("kill @a", $this->createSender("op", self::ALL_PERMISSIONS)));
    }
}
