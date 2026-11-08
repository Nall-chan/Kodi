<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/KodiRPCClass.php';

/**
 * Tests der Klasse Kodi_RPC_Data (Erzeugen, Parsen und Serialisieren von JSON-RPC Daten).
 */
class KodiRPCDataTest extends TestCase
{
    private const GUID = '{11111111-2222-3333-4444-555555555555}';

    public function testConstructorMethodRequest(): void
    {
        $Data = new Kodi_RPC_Data('Player', 'GetActivePlayers', ['a' => 1], 7);
        $this->assertSame(Kodi_RPC_Data::$MethodTyp, $Data->Typ);
        $this->assertSame('Player', $Data->Namespace);
        $this->assertSame('GetActivePlayers', $Data->Method);
        $this->assertSame(7, $Data->Id);
        $this->assertEquals((object) ['a' => 1], $Data->Params);
        $this->assertSame('Player.GetActivePlayers', $Data->GetCalledMethod());
    }

    public function testConstructorWithoutMethodIsResult(): void
    {
        $Data = new Kodi_RPC_Data('Player');
        $this->assertSame(Kodi_RPC_Data::$ResultTyp, $Data->Typ);
    }

    public function testConstructorGeneratesId(): void
    {
        $Data = new Kodi_RPC_Data('Player', 'X');
        $this->assertIsInt($Data->Id);
        $this->assertGreaterThanOrEqual(0, $Data->Id);
        $this->assertLessThanOrEqual(10000, $Data->Id);
    }

    public function testConstructorIdZeroOrNegativeIsEvent(): void
    {
        $Event = new Kodi_RPC_Data('Player', 'OnPlay', ['data' => []], 0);
        $this->assertSame(Kodi_RPC_Data::$EventTyp, $Event->Typ);
        $this->assertNull($Event->Id);
        $Event = new Kodi_RPC_Data('Player', 'OnPlay', null, -5);
        $this->assertSame(Kodi_RPC_Data::$EventTyp, $Event->Typ);
    }

    public function testParamsObjectAndNull(): void
    {
        $Object = new stdClass();
        $Object->x = 'y';
        $Data = new Kodi_RPC_Data('A', 'B', $Object, 1);
        $this->assertSame('y', $Data->Params->x);
        $Data = new Kodi_RPC_Data('A', 'B', null, 1);
        $this->assertNull($Data->Params);
    }

    public function testGetCalledMethodWithoutNamespace(): void
    {
        $Data = new Kodi_RPC_Data(null, 'Ping', null, 1);
        $this->assertSame('Ping', $Data->GetCalledMethod());
    }

    public function testMagicCall(): void
    {
        $Data = new Kodi_RPC_Data('Player');
        $Data->GetProperties(['playerid' => 1]);
        $this->assertSame('GetProperties', $Data->Method);
        $this->assertSame(Kodi_RPC_Data::$MethodTyp, $Data->Typ);
        $this->assertEquals((object) ['playerid' => 1], $Data->Params);
        $this->assertIsInt($Data->Id);
        $Data = new Kodi_RPC_Data('Player');
        $Data->Stop();
        $this->assertEquals(new stdClass(), $Data->Params);
    }

    public function testParseResult(): void
    {
        $Data = new Kodi_RPC_Data();
        $this->assertTrue($Data->CreateFromJSONString('{"id":42,"jsonrpc":"2.0","result":{"volume":50}}'));
        $this->assertSame(Kodi_RPC_Data::$ResultTyp, $Data->Typ);
        $this->assertSame(42, $Data->Id);
        $this->assertSame(50, $Data->GetResult()->volume);
    }

    public function testParseResultScalarAndEmpty(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"id":1,"jsonrpc":"2.0","result":"OK"}');
        $this->assertSame('OK', $Data->GetResult());
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"id":1,"jsonrpc":"2.0"}');
        $this->assertSame([], $Data->GetResult());
    }

    public function testParseEvent(): void
    {
        $Data = new Kodi_RPC_Data();
        $this->assertTrue($Data->CreateFromJSONString('{"jsonrpc":"2.0","method":"Player.OnPlay","params":{"data":{"player":{"playerid":0}},"sender":"xbmc"}}'));
        $this->assertSame(Kodi_RPC_Data::$EventTyp, $Data->Typ);
        $this->assertNull($Data->Id);
        $this->assertSame('Player', $Data->Namespace);
        $this->assertSame('OnPlay', $Data->Method);
        $this->assertSame(0, $Data->GetEvent()->player->playerid);
    }

    public function testParseMethodWithDotsInName(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"jsonrpc":"2.0","method":"A.B.C","params":{}}');
        $this->assertSame('A', $Data->Namespace);
        $this->assertSame('B.C', $Data->Method);
    }

    public function testGetEventWithoutData(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"jsonrpc":"2.0","method":"System.OnQuit","params":{"sender":"xbmc"}}');
        $this->assertNull($Data->GetEvent());
    }

    public function testParseInvalidJson(): void
    {
        $Data = new Kodi_RPC_Data();
        $this->assertFalse($Data->CreateFromJSONString(''));
        $this->assertFalse($Data->CreateFromJSONString('{"id":1'));
        $this->assertFalse($Data->CreateFromJSONString('null'));
    }

    public function testParseErrorWithData(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"error":{"code":-32602,"data":{"method":"X","stack":{"message":"Invalid params","name":"n"}},"message":"Invalid params."},"id":5,"jsonrpc":"2.0"}');
        $Result = $Data->GetResult();
        $this->assertInstanceOf(KodiRPCException::class, $Result);
        $this->assertSame(-32602, $Result->getCode());
        $this->assertSame('Invalid params', $Result->getMessage());
        $this->assertSame(5, $Data->Id);
    }

    public function testErrorStackWithoutMessage(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"error":{"code":-32100,"data":{"message":"Failed","stack":{"name":"Param"}},"message":"x"},"id":5}');
        $this->assertSame('Failed:Param', $Data->GetResult()->getMessage());
    }

    public function testErrorDataWithoutStack(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"error":{"code":-32100,"data":{"message":"Failed"},"message":"x"},"id":5}');
        $this->assertSame('Failed', $Data->GetResult()->getMessage());
        $this->assertSame(-32100, $Data->GetResult()->getCode());
    }

    public function testErrorWithoutData(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"error":{"code":-32601,"message":"Method not found."},"id":5}');
        $this->assertSame('Method not found.', $Data->GetResult()->getMessage());
        $this->assertSame(-32601, $Data->GetResult()->getCode());
    }

    public function testErrorTakesPrecedenceOverResult(): void
    {
        $Data = new Kodi_RPC_Data();
        $Data->CreateFromJSONString('{"error":{"code":1,"message":"e"},"result":"OK","id":1}');
        $this->assertInstanceOf(KodiRPCException::class, $Data->GetResult());
    }

    public function testToRawRPCJSONString(): void
    {
        $Data = new Kodi_RPC_Data('Player', 'GetProperties', ['playerid' => 1, 'f' => 1.0], 12);
        $Json = json_decode($Data->ToRawRPCJSONString());
        $this->assertSame('2.0', $Json->jsonrpc);
        $this->assertSame('Player.GetProperties', $Json->method);
        $this->assertSame(12, $Json->id);
        $this->assertSame(1, $Json->params->playerid);
        $this->assertStringContainsString('"f":1.0', $Data->ToRawRPCJSONString());
    }

    public function testToRawRPCJSONStringWithoutParamsAndNamespace(): void
    {
        $Json = json_decode((new Kodi_RPC_Data(null, 'Ping', null, 3))->ToRawRPCJSONString());
        $this->assertSame('Ping', $Json->method);
        $this->assertFalse(property_exists($Json, 'params'));
    }

    public function testToRPCJSONString(): void
    {
        $Data = new Kodi_RPC_Data('Application', 'SetVolume', ['volume' => 30], 9);
        $Outer = json_decode($Data->ToRPCJSONString(self::GUID));
        $this->assertSame(self::GUID, $Outer->DataID);
        $Inner = json_decode(hex2bin($Outer->Buffer));
        $this->assertSame('Application.SetVolume', $Inner->method);
        $this->assertSame(30, $Inner->params->volume);
        $this->assertSame(9, $Inner->id);
    }

    public function testToJSONStringRoundTrip(): void
    {
        $Data = new Kodi_RPC_Data('Player', 'GetItem', ['playerid' => 1], 33);
        $Json = json_decode($Data->ToJSONString(self::GUID));
        $this->assertSame(self::GUID, $Json->DataID);
        $this->assertSame(33, $Json->Id);
        $this->assertSame('Player', $Json->Namespace);
        $this->assertSame('GetItem', $Json->Method);
        $this->assertSame(Kodi_RPC_Data::$MethodTyp, $Json->Typ);

        $Copy = new Kodi_RPC_Data();
        $Copy->CreateFromGenericObject($Json);
        $this->assertSame(33, $Copy->Id);
        $this->assertSame('Player.GetItem', $Copy->GetCalledMethod());
        $this->assertSame(1, $Copy->Params->playerid);
        $this->assertSame(Kodi_RPC_Data::$MethodTyp, $Copy->Typ);
    }

    public function testToJSONStringOmitsNull(): void
    {
        $Json = json_decode((new Kodi_RPC_Data('A', 'B', null, 1))->ToJSONString(self::GUID));
        $this->assertFalse(property_exists($Json, 'Params'));
        $this->assertFalse(property_exists($Json, 'Error'));
        $this->assertFalse(property_exists($Json, 'Result'));
    }

    public function testResultRoundTripKeepsId(): void
    {
        $Reply = new Kodi_RPC_Data();
        $Reply->CreateFromJSONString('{"id":4711,"jsonrpc":"2.0","result":{"a":[1,2]}}');
        $Copy = new Kodi_RPC_Data();
        $Copy->CreateFromGenericObject(json_decode($Reply->ToJSONString('')));
        $this->assertSame(Kodi_RPC_Data::$ResultTyp, $Copy->Typ);
        $this->assertSame(4711, $Copy->Id);
        $this->assertSame([1, 2], $Copy->GetResult()->a);
    }

    public function testEventRoundTrip(): void
    {
        $Event = new Kodi_RPC_Data();
        $Event->CreateFromJSONString('{"jsonrpc":"2.0","method":"Player.OnStop","params":{"data":{"end":true}}}');
        $Copy = new Kodi_RPC_Data();
        $Copy->CreateFromGenericObject(json_decode($Event->ToJSONString(self::GUID)));
        $this->assertSame(Kodi_RPC_Data::$EventTyp, $Copy->Typ);
        // Hinweis: CreateFromGenericObject setzt Id bei Events nicht auf null (bleibt die Zufalls-Id des Konstruktors), siehe Bericht.
        $this->assertTrue($Copy->GetEvent()->end);
    }

    public function testCreateFromGenericObjectWithoutIdIsEvent(): void
    {
        $Copy = new Kodi_RPC_Data();
        $Copy->CreateFromGenericObject((object) ['Namespace' => 'GUI', 'Method' => 'OnScreensaverActivated', 'Params' => (object) ['data' => 1]]);
        $this->assertSame(Kodi_RPC_Data::$EventTyp, $Copy->Typ);
    }

    public function testToArray(): void
    {
        $Data = new Kodi_RPC_Data();
        $this->assertSame(['a' => ['b' => 1], 'c' => [1, 2]], $Data->ToArray(json_decode('{"a":{"b":1},"c":[1,2]}')));
    }
}
