<?php

class FireBlock extends FlowableBlock implements LightingBlock{
	public static $blockID;
	public static $spread = false;
	private const NEIGHBORS = [[1, 0, 0], [-1, 0, 0], [0, -1, 0], [0, 1, 0], [0, 0, -1], [0, 0, 1]];
	public static $flammability = [];
	public static $fireCatchingChance = [];
	
	public function __construct($meta = 0){
		parent::__construct(FIRE, $meta, "Fire");
		$this->isReplaceable = true;
		$this->breakable = false;
		$this->isFullBlock = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$fire;
		$this->lightEmission = 15;
	}
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	public static function setFlammabilityAndCatchingChance($blockID, $flammability, $v){
		self::$flammability[$blockID] = $flammability;
		self::$fireCatchingChance[$blockID] = $v;
	}
	
	public static function canBurn(Level $level, $x, $y, $z){
		return (self::$flammability[$level->level->getBlockID($x, $y, $z)] ?? 0) > 0;
	}

	private static function getFireOdds(Level $level, $x, $y, $z){
		$odds = 0;
		foreach(self::NEIGHBORS as [$dx, $dy, $dz]){
			$id = $level->level->getBlockID($x + $dx, $y + $dy, $z + $dz);
			$odds = max($odds, self::$flammability[$id] ?? 0);
		}
		return $odds;
	}
	
	public static function onPlace(Level $level, $x, $y, $z){
		ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, 30);
	}
	
	public function getDrops(Item $item, Player $player){
		return array();
	}
	public function getMaxLightValue(){
		return 15;
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$b = $level->level->getBlockID($x, $y - 1, $z);
		if(!StaticBlock::getIsSolid($b) && (!self::$spread || !self::getFireOdds($level, $x, $y, $z))){
			$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
		}
	}
	
	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type !== BLOCK_UPDATE_SCHEDULED || $level->level->getBlockID($x, $y, $z) != FIRE) return;
		$age = $level->level->getBlockDamage($x, $y, $z);
		$below = $level->level->getBlockID($x, $y - 1, $z);
		if($below != NETHERRACK){
			$fuel = self::$spread && self::getFireOdds($level, $x, $y, $z) > 0;
			if((!$fuel && ($age > 3 || !StaticBlock::getIsSolid($below))) || ($age == 15 && !self::canBurn($level, $x, $y - 1, $z) && mt_rand(0, 3) == 0)){
				$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
				return;
			}
		}
		if($age < 15 && mt_rand(0, 2) == 2){
			$level->fastSetBlockUpdateMeta($x, $y, $z, $age + 1);
		}
		ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, mt_rand(30, 39));
		if(!self::$spread || $age <= 2 || ($age != 15 && ($age & 1))) return;

		foreach(self::NEIGHBORS as [$dx, $dy, $dz]){
			$id = $level->level->getBlockID($x + $dx, $y + $dy, $z + $dz);
			$limit = $age == 15 ? 1 : ($dy == 0 ? 300 : 250);
			if(mt_rand(0, $limit - 1) >= (self::$fireCatchingChance[$id] ?? 0)) continue;
			if($id == TNT){
				TNTBlock::prime($level, $x + $dx, $y + $dy, $z + $dz);
			}else{
				$level->fastSetBlockUpdate($x + $dx, $y + $dy, $z + $dz, mt_rand(0, 1) ? AIR : FIRE, 0, true);
			}
		}
		if($age == 15) return;
		for($xx = $x - 1; $xx <= $x + 1; ++$xx){
			for($zz = $z - 1; $zz <= $z + 1; ++$zz){
				for($yy = max(0, $y - 1); $yy <= min(127, $y + 4); ++$yy){
					if($level->level->getBlockID($xx, $yy, $zz) != AIR) continue;
					$odds = self::getFireOdds($level, $xx, $yy, $zz);
					if($odds > 0 && mt_rand(0, 100 * max(1, $yy - $y) - 1) <= $odds){
						$level->fastSetBlockUpdate($xx, $yy, $zz, FIRE, 0, true);
					}
				}
			}
		}
	}
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		parent::place($item, $player, $block, $target, $face, $fx, $fy, $fz);
		$this->level->scheduleBlockUpdate($this, 30, BLOCK_UPDATE_SCHEDULED);
		
		
	}
}
