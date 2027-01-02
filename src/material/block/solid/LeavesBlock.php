<?php

class LeavesBlock extends TransparentBlock{
	public static $blockID;
	public static $names = [
		LeavesBlock::OAK => "Oak Leaves",
		LeavesBlock::SPRUCE => "Spruce Leaves",
		LeavesBlock::BIRCH => "Birch Leaves",
		3 => "",
	];
	const OAK = 0;
	const SPRUCE = 1;
	const BIRCH = 2;
	public function __construct($meta = 0){
		parent::__construct(LEAVES, $meta, "Leaves");
		
		$this->name = static::$names[$this->meta & 0x03] ?? "Leaves";
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$leaves;
		$this->lightBlock = 1;
	}
	
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		return [new AxisAlignedBB($x, $y, $z, $x + 1, $y + 1, $z + 1)];
	}
	
	public static function markLeavesNearby(Level $level, $x, $y, $z){
		for($xx = -1; $xx <= 1; ++$xx){
			for($yy = -1; $yy <= 1; ++$yy){
				for($zz = -1; $zz <= 1; ++$zz){
					if($xx === 0 && $yy === 0 && $zz === 0) continue;
					$lx = $x + $xx;
					$ly = $y + $yy;
					$lz = $z + $zz;
					if($level->level->getBlockID($lx, $ly, $lz) === LEAVES){
						$meta = $level->level->getBlockDamage($lx, $ly, $lz);
						if(($meta & 4) === 0){
							$level->fastSetBlockUpdateMeta($lx, $ly, $lz, $meta | 4, false);
						}
					}
				}
			}
		}
	}
	
	public function onBreak(Item $item, Player $player){
		self::markLeavesNearby($this->level, $this->x, $this->y, $this->z);
		return parent::onBreak($item, $player);
	}
	
	public static function onRandomTick(Level $level, $x, $y, $z){
		//Ported from LeafTile::tick (MCPE 0.8.1)
		$data = $level->level->getBlockDamage($x, $y, $z);
		if(($data & 0xC) == 4){
			$yzo = 32 * 32;
			$co = 32 / 2;
			$treeBlocksNearby = array_fill(0, 32 * 32 * 32, 0);
			for($xx = -4; $xx <= 4; ++$xx){
				for($yy = -4; $yy <= 4; ++$yy){
					for($zz = -4; $zz <= 4; ++$zz){
						$tile = $level->level->getBlockID($x + $xx, $y + $yy, $z + $zz);
						$idx = (($xx + $co) * $yzo) + (($yy + $co) * 32) + $zz + $co;
						if($tile === TRUNK){
							$treeBlocksNearby[$idx] = 0;
						}elseif($tile === LEAVES){
							$treeBlocksNearby[$idx] = -2;
						}else{
							$treeBlocksNearby[$idx] = -1;
						}
					}
				}
			}
			for($type = 1; $type <= 4; ++$type){
				for($xx = -4; $xx <= 4; ++$xx){
					for($yy = -4; $yy <= 4; ++$yy){
						for($zz = -4; $zz <= 4; ++$zz){
							$idx = (($xx + $co) * $yzo) + (($yy + $co) * 32) + $zz + $co;
							if($treeBlocksNearby[$idx] != $type - 1) continue;
							if($treeBlocksNearby[((($xx + $co) - 1) * $yzo) + (($yy + $co) * 32) + $zz + $co] == -2){
								$treeBlocksNearby[((($xx + $co) - 1) * $yzo) + (($yy + $co) * 32) + $zz + $co] = $type;
							}
							if($treeBlocksNearby[((($xx + $co) + 1) * $yzo) + (($yy + $co) * 32) + $zz + $co] == -2){
								$treeBlocksNearby[((($xx + $co) + 1) * $yzo) + (($yy + $co) * 32) + $zz + $co] = $type;
							}
							if($treeBlocksNearby[(($xx + $co) * $yzo) + ((($yy + $co) - 1) * 32) + $zz + $co] == -2){
								$treeBlocksNearby[(($xx + $co) * $yzo) + ((($yy + $co) - 1) * 32) + $zz + $co] = $type;
							}
							if($treeBlocksNearby[(($xx + $co) * $yzo) + ((($yy + $co) + 1) * 32) + $zz + $co] == -2){
								$treeBlocksNearby[(($xx + $co) * $yzo) + ((($yy + $co) + 1) * 32) + $zz + $co] = $type;
							}
							if($treeBlocksNearby[(($xx + $co) * $yzo) + (($yy + $co) * 32) + ($zz + $co) - 1] == -2){
								$treeBlocksNearby[(($xx + $co) * $yzo) + (($yy + $co) * 32) + ($zz + $co) - 1] = $type;
							}
							if($treeBlocksNearby[(($xx + $co) * $yzo) + (($yy + $co) * 32) + ($zz + $co) + 1] == -2){
								$treeBlocksNearby[(($xx + $co) * $yzo) + (($yy + $co) * 32) + ($zz + $co) + 1] = $type;
							}
						}
					}
				}
			}
			if($treeBlocksNearby[($co * $yzo) + ($co * 32) + $co] < 0){
				if($level->random->nextInt(20) == 0){
					ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(SAPLING, $data & 3, 1));
				}
				if(($data & 3) == 0 && $level->random->nextInt(200) == 0){
					ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(APPLE, 0, 1));
				}
				$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true, false);
				self::markLeavesNearby($level, $x, $y, $z);
			}else{
				$level->fastSetBlockUpdateMeta($x, $y, $z, $data & 0xFB, false);
			}
		}
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		//MCPE uses 0x04 to mark leaves that should be checked for decay
		if($player instanceof Player && $player != PlayerNull::$INSTANCE) $this->meta |= 0x04;
		$this->level->setBlock($this, $this, true, false, true);
	}
	
	public function getDrops(Item $item, Player $player){
		$drops = array();
		if($item->isShears()){
			$drops[] = array(LEAVES, $this->meta & 0x03, 1);
		}else{
			if(mt_rand(1,20) === 1){ //Saplings
				$drops[] = array(SAPLING, $this->meta & 0x03, 1);
			}
			if(($this->meta & 0x03) === LeavesBlock::OAK and mt_rand(1,200) === 1){ //Apples
				$drops[] = array(APPLE, 0, 1);
			}
		}
		return $drops;
	}
}
