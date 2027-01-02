<?php

class FireBlock extends FlowableBlock implements LightingBlock{
	public static $blockID;
	public static $spread = false;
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
	
	public static function checkBurn(Level $level, $x, $y, $z, $a6, $random){
		$v11 = self::$fireCatchingChance[$level->level->getBlockID($x, $y, $z)] ?? 0;
		if($random->nextInt($a6) < $v11){
			$v12 = $level->level->getBlockID($x, $y, $z);
			$level->fastSetBlockUpdate($x, $y, $z, $random->nextInt(2) != 0 ? 0 : FIRE, 0, true);
			if($v12 == TNT){
				TNTBlock::destroy($level, $x, $y, $z, 1);
			}
		}
	}
	
	public static function getFireOdds(Level $level, $x, $y, $z){
		if($level->level->getBlockID($x, $y, $z) == 0){
			$fl1 = self::getFlammability($level, $x + 1, $y, $z, 0);
			$fl2 = self::getFlammability($level, $x - 1, $y, $z, $fl1);
			$fl3 = self::getFlammability($level, $x, $y - 1, $z, $fl2);
			$fl4 = self::getFlammability($level, $x, $y + 1, $z, $fl3);
			$fl5 = self::getFlammability($level, $x, $y, $z - 1, $fl4);
			return self::getFlammability($level, $x, $y, $z + 1, $fl5);
		}
		return 0;
	}
	
	public static function getFlammability(Level $level, $x, $y, $z, $mx){
		$res = self::$flammability[$level->level->getBlockID($x, $y, $z)] ?? 0;
		if($res < $mx) return $mx;
		return $res;
	}
	
	public static function isValidFireLocation(Level $level, $x, $y, $z){
		return self::canBurn($level, $x + 1, $y, $z) || self::canBurn($level, $x - 1, $y, $z) || self::canBurn($level, $x, $y - 1, $z) || self::canBurn($level, $x, $y + 1, $z) || self::canBurn($level, $x, $y, $z - 1) || self::canBurn($level, $x, $y, $z + 1);
	}
	
	public static function mayPlace(Level $level, $x, $y, $z){
		return $level->isSolidBlockingTile($x, $y - 1, $z) || self::isValidFireLocation($level, $x, $y, $z);
	}
	
	public static function getTickDelay(){
		return 30;
	}
	
	public static function onPlace(Level $level, $x, $y, $z){
		if(self::mayPlace($level, $x, $y, $z)){
			ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, self::getTickDelay());
		}else{
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if(!self::mayPlace($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}
	
	public static function onUpdate(Level $level, $x, $y, $z, $type){
		if($type !== BLOCK_UPDATE_SCHEDULED || $level->level->getBlockID($x, $y, $z) != FIRE){
			return;
		}
		$random = new XorShift128Random();
		
		$v26 = $y - 1;
		$v11 = $level->level->getBlockID($x, $y - 1, $z);
		$blockID = NETHERRACK;
		if(!self::mayPlace($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			return;
		}
		$v25 = $level->level->getBlockDamage($x, $y, $z);
		if($v25 <= 14){
			$v12 = $random->nextInt(3);
			$level->fastSetBlockUpdateMeta($x, $y, $z, $v25 + ($v12 >> 1), false);
		}
		ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED, ($random->nextInt(10)) + self::getTickDelay());
		if($v11 != $blockID){
			if(!self::isValidFireLocation($level, $x, $y, $z)){
				if($level->isSolidBlockingTile($x, $v26, $z) && $v25 <= 3){
					return;
				}
				$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
				return;
			}
			if(!self::canBurn($level, $x, $v26, $z) && $v25 == 15 && ($random->nextInt(4)) == 0){
				$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
				return;
			}
		}
		if(!self::$spread) return;
		if(($v25 & 1) == 0){
			if($v25 <= 2){
				return;
			}
			self::checkBurn($level, $x + 1, $y, $z, 300, $random);
			self::checkBurn($level, $x - 1, $y, $z, 300, $random);
			self::checkBurn($level, $x, $v26, $z, 250, $random);
			self::checkBurn($level, $x, $y + 1, $z, 250, $random);
			self::checkBurn($level, $x, $y, $z - 1, 300, $random);
			self::checkBurn($level, $x, $y, $z + 1, 300, $random);
			$v29 = $y + 1;
			for($v15 = $x - 1; $v15 <= $x + 1; ++$v15){
				for($i = $z - 1; $i <= $z + 1; ++$i){
					$v20 = $v26;
					$v21 = 0;
					while($v20 <= $y + 4){
						if($v15 != $x || $v20 != $y || $i != $z){
							if($v20 <= $v29){
								$t = 100;
							}else{
								$t = $v21 - 100;
							}
							$fireOdds = self::getFireOdds($level, $v15, $v20, $i);
							if($fireOdds > 0 && $random->nextInt($t) <= $fireOdds){
								$level->fastSetBlockUpdate($v15, $v20, $i, FIRE, 0, true);
							}
						}
						++$v20;
						$v21 += 100;
					}
				}
			}
		}
		if($v25 == 15){
			self::checkBurn($level, $x + 1, $y, $z, 1, $random);
			self::checkBurn($level, $x - 1, $y, $z, 1, $random);
			self::checkBurn($level, $x, $v26, $z, 1, $random);
			self::checkBurn($level, $x, $y + 1, $z, 1, $random);
			self::checkBurn($level, $x, $y, $z - 1, 1, $random);
			self::checkBurn($level, $x, $y, $z + 1, 1, $random);
		}
	}
	
	public function getDrops(Item $item, Player $player){
		return array();
	}
	public function getMaxLightValue(){
		return 15;
	}
}
