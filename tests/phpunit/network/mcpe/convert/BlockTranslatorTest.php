<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\convert;

use PHPUnit\Framework\TestCase;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

class BlockTranslatorTest extends TestCase{

	public function testAllBlockStatesSerializeWithSequentialIds() : void{
		$blockTranslator = (new TypeConverter(ProtocolInfo::CURRENT_PROTOCOL, false))->getBlockTranslator();
		self::assertFalse($blockTranslator->useBlockNetworkIdsHashes());
		foreach(RuntimeBlockStateRegistry::getInstance()->getAllKnownStates() as $state){
			$blockTranslator->internalIdToNetworkId($state->getStateId());
		}
	}

	public function testAllBlockStatesSerializeWithHashedIds() : void{
		$blockTranslator = (new TypeConverter(ProtocolInfo::CURRENT_PROTOCOL, true))->getBlockTranslator();
		self::assertTrue($blockTranslator->useBlockNetworkIdsHashes());
		foreach(RuntimeBlockStateRegistry::getInstance()->getAllKnownStates() as $state){
			$blockTranslator->internalIdToNetworkId($state->getStateId());
		}
	}
}
