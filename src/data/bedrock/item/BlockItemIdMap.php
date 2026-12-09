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

namespace pocketmine\data\bedrock\item;

use pocketmine\data\bedrock\BedrockDataFiles;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Filesystem;
use pocketmine\utils\ProtocolSingletonTrait;
use function array_flip;
use function is_array;
use function json_decode;
use function str_replace;
use const JSON_THROW_ON_ERROR;

/**
 * Bidirectional map of block IDs to their corresponding blockitem IDs, used for storing items on disk.
 * Older protocols have their own map, since blockitem names changed between versions.
 */
final class BlockItemIdMap{
	use ProtocolSingletonTrait {
		ProtocolSingletonTrait::__construct as private __protocolConstruct;
	}

	/**
	 * BedrockData file suffix of each protocol's map. Protocols without a file of their own use the one with the same data.
	 */
	private const PATHS = [
		ProtocolInfo::CURRENT_PROTOCOL => "",
		ProtocolInfo::PROTOCOL_1_26_60 => "-1.26.60",
		ProtocolInfo::PROTOCOL_1_26_50 => "-1.26.50",
		ProtocolInfo::PROTOCOL_1_26_45 => "-1.26.40",
		ProtocolInfo::PROTOCOL_1_26_44 => "-1.26.40",
		ProtocolInfo::PROTOCOL_1_26_40 => "-1.26.40",
		ProtocolInfo::PROTOCOL_1_26_30 => "-1.26.30",
		ProtocolInfo::PROTOCOL_1_26_20 => "-1.26.20",
		ProtocolInfo::PROTOCOL_1_26_10 => "-1.26.10",
		ProtocolInfo::PROTOCOL_1_26_0 => "-1.26.0",
		ProtocolInfo::PROTOCOL_1_21_130 => "-1.26.0",
		ProtocolInfo::PROTOCOL_1_21_124 => "-1.26.0",
		ProtocolInfo::PROTOCOL_1_21_120 => "-1.26.0",
		ProtocolInfo::PROTOCOL_1_21_111 => "-1.26.0",
		ProtocolInfo::PROTOCOL_1_21_100 => "-1.21.100",
		ProtocolInfo::PROTOCOL_1_21_93 => "-1.21.93",
		ProtocolInfo::PROTOCOL_1_21_90 => "-1.21.93",
		ProtocolInfo::PROTOCOL_1_21_80 => "-1.21.93",
		ProtocolInfo::PROTOCOL_1_21_70 => "-1.21.70",
		ProtocolInfo::PROTOCOL_1_21_60 => "-1.21.60",
		ProtocolInfo::PROTOCOL_1_21_50 => "-1.21.60",
		ProtocolInfo::PROTOCOL_1_21_40 => "-1.21.40",
		ProtocolInfo::PROTOCOL_1_21_30 => "-1.21.30",
		ProtocolInfo::PROTOCOL_1_21_20 => "-1.21.20",
		ProtocolInfo::PROTOCOL_1_21_2 => "-1.21.2",
		ProtocolInfo::PROTOCOL_1_21_0 => "-1.21.2",
		ProtocolInfo::PROTOCOL_1_20_80 => "-1.20.80",
		ProtocolInfo::PROTOCOL_1_20_70 => "-1.20.70",
		ProtocolInfo::PROTOCOL_1_20_60 => "-1.20.60",
		ProtocolInfo::PROTOCOL_1_20_50 => "-1.20.50",
		ProtocolInfo::PROTOCOL_1_20_40 => "-1.20.40",
		ProtocolInfo::PROTOCOL_1_20_30 => "-1.20.40",
		ProtocolInfo::PROTOCOL_1_20_10 => "-1.20.10",
		ProtocolInfo::PROTOCOL_1_20_0 => "-1.20.0",
	];

	/**
	 * Protocols that share the same data file share the decoded table
	 * @var string[][]
	 * @phpstan-var array<string, array<string, string>>
	 */
	private static array $loaded = [];

	private static function make(int $protocolId) : self{
		$suffix = self::PATHS[$protocolId];
		$path = str_replace(".json", $suffix . ".json", BedrockDataFiles::BLOCK_ID_TO_ITEM_ID_MAP_JSON);
		return new self($protocolId, self::$loaded[$suffix] ??= self::loadFromFile($path));
	}

	/**
	 * @return string[]
	 * @phpstan-return array<string, string>
	 */
	private static function loadFromFile(string $path) : array{
		$map = json_decode(
			Filesystem::fileGetContents($path),
			associative: true,
			flags: JSON_THROW_ON_ERROR
		);
		if(!is_array($map)){
			throw new AssumptionFailedError("Invalid blockitem ID mapping table, expected array as root type");
		}

		return $map;
	}

	/**
	 * @var string[]
	 * @phpstan-var array<string, string>
	 */
	private array $itemToBlockId;

	/**
	 * @param string[] $blockToItemId
	 * @phpstan-param array<string, string> $blockToItemId
	 */
	public function __construct(int $protocolId, private array $blockToItemId){
		$this->__protocolConstruct($protocolId);
		$this->itemToBlockId = array_flip($this->blockToItemId);
	}

	public function lookupItemId(string $blockId) : ?string{
		return $this->blockToItemId[$blockId] ?? null;
	}

	public function lookupBlockId(string $itemId) : ?string{
		return $this->itemToBlockId[$itemId] ?? null;
	}
}
