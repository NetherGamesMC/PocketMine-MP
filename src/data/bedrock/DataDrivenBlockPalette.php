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

namespace pocketmine\data\bedrock;

use pocketmine\data\SavedDataLoadingException;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\network\mcpe\protocol\types\BlockPaletteEntry;
use pocketmine\network\mcpe\protocol\types\CacheableNbt;
use pocketmine\utils\Filesystem;
use pocketmine\utils\ProtocolSingletonTrait;
use function get_debug_type;
use function str_replace;

/**
 * The block palette of the data driven blocks, which the start of the game tells to the clients since 1.26.50.
 * Older protocols never get a palette, so they have no entry in the table.
 *
 * @internal
 */
final class DataDrivenBlockPalette{
	use ProtocolSingletonTrait;

	private const PATHS = [
		ProtocolInfo::CURRENT_PROTOCOL => "",
		ProtocolInfo::PROTOCOL_1_26_60 => "-1.26.60",
		ProtocolInfo::PROTOCOL_1_26_50 => "-1.26.50",
	];

	private static function make(int $protocolId) : self{
		$filePath = str_replace(".nbt", self::PATHS[$protocolId] . ".nbt", BedrockDataFiles::DATA_DRIVEN_BLOCKS_NBT);
		$nbt = (new NetworkNbtSerializer())->read(Filesystem::fileGetContents($filePath))->getTag();
		if(!$nbt instanceof CompoundTag){
			throw new SavedDataLoadingException("$filePath should contain a CompoundTag, got " . get_debug_type($nbt));
		}
		$paletteNBT = $nbt->getListTag("blockPalette");
		if($paletteNBT === null){
			throw new SavedDataLoadingException("$filePath should contain a blockPalette ListTag");
		}
		$palette = [];
		foreach($paletteNBT->getValue() as $entryNBT){
			if(!$entryNBT instanceof CompoundTag){
				throw new SavedDataLoadingException("$filePath blockPalette should contain CompoundTag entries, got " . get_debug_type($entryNBT));
			}
			$name = $entryNBT->getString("name");
			$states = $entryNBT->getCompoundTag("states");
			if($states === null){
				throw new SavedDataLoadingException("$filePath blockPalette entry $name should contain a states CompoundTag");
			}
			$palette[] = new BlockPaletteEntry($name, new CacheableNbt($states));
		}

		return new self($palette);
	}

	/** @phpstan-param list<BlockPaletteEntry> $entries */
	public function __construct(
		private array $entries
	){}

	/**
	 * @return BlockPaletteEntry[]
	 * @phpstan-return list<BlockPaletteEntry>
	 */
	public function getEntries() : array{
		return $this->entries;
	}
}
