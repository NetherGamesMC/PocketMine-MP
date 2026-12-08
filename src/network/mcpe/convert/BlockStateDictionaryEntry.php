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

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\Tag;
use pocketmine\nbt\TreeRoot;
use pocketmine\utils\Binary;
use pocketmine\utils\Utils;
use function count;
use function hash;
use function ksort;
use const SORT_STRING;

final class BlockStateDictionaryEntry{
	// network ID for minecraft:unknown.
	private const MINECRAFT_UNKNOWN = -2;

	/**
	 * @var string[]
	 * @phpstan-var array<string, string>
	 */
	private static array $uniqueRawStates = [];

	private string $rawStateProperties;
	private ?int $networkIdHash = null;

	/**
	 * @param Tag[] $stateProperties
	 * @phpstan-param array<string, Tag> $stateProperties
	 */
	public function __construct(
		private string $stateName,
		array $stateProperties,
		private int $meta,
		private ?BlockStateData $oldBlockStateData
	){
		$rawStateProperties = self::encodeStateProperties($stateProperties);
		$this->rawStateProperties = self::$uniqueRawStates[$rawStateProperties] ??= $rawStateProperties;
	}

	public function getStateName() : string{ return $this->stateName; }

	public function getRawStateProperties() : string{ return $this->rawStateProperties; }

	public function generateStateData() : BlockStateData{
		return $this->oldBlockStateData ?? $this->generateCurrentStateData();
	}

	public function generateCurrentStateData() : BlockStateData{
		return new BlockStateData(
			$this->stateName,
			self::decodeStateProperties($this->rawStateProperties),
			BlockStateData::CURRENT_VERSION
		);
	}

	public function getMeta() : int{ return $this->meta; }

	public function getNetworkIdHash() : int{
		//the client hashes the state as it appears in its own palette, so if the upgrader changed it, hash the original
		return $this->networkIdHash ??= $this->oldBlockStateData !== null ?
			self::calculateNetworkIdHash($this->oldBlockStateData->getName(), $this->oldBlockStateData->getStates()) :
			self::calculateNetworkIdHash($this->stateName, self::decodeStateProperties($this->rawStateProperties));
	}

	/**
	 * @param Tag[] $stateProperties
	 * @phpstan-param array<string, Tag> $stateProperties
	 */
	private static function calculateNetworkIdHash(string $stateName, array $stateProperties) : int{
		if($stateName === "minecraft:unknown"){
			return self::MINECRAFT_UNKNOWN;
		}

		ksort($stateProperties, SORT_STRING);
		$statesTag = CompoundTag::create();
		foreach(Utils::stringifyKeys($stateProperties) as $name => $value){
			$statesTag->setTag($name, $value);
		}

		$stateNbt = CompoundTag::create()
			->setString(BlockStateData::TAG_NAME, $stateName)
			->setTag(BlockStateData::TAG_STATES, $statesTag);
		$encodedState = (new LittleEndianNbtSerializer())->write(new TreeRoot($stateNbt));

		return Binary::readInt(hash('fnv1a32', $encodedState, binary: true));
	}

	/**
	 * @return Tag[]
	 */
	public static function decodeStateProperties(string $rawProperties) : array{
		if($rawProperties === ""){
			return [];
		}
		return (new LittleEndianNbtSerializer())->read($rawProperties)->mustGetCompoundTag()->getValue();
	}

	/**
	 * @param Tag[] $properties
	 * @phpstan-param array<string, Tag> $properties
	 */
	public static function encodeStateProperties(array $properties) : string{
		if(count($properties) === 0){
			return "";
		}
		//TODO: make a more efficient encoding - NBT will do for now, but it's not very compact
		ksort($properties, SORT_STRING);
		$tag = new CompoundTag();
		foreach(Utils::stringifyKeys($properties) as $k => $v){
			$tag->setTag($k, $v);
		}
		return (new LittleEndianNbtSerializer())->write(new TreeRoot($tag));
	}
}
