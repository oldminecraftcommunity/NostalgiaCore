<?php
require_once("RailBaseBlock.php");
class PoweredRailBlock extends RailBaseBlock{
	public static $blockID;
	public static $canRotate = true;
	public function __construct($meta = 0){
		parent::__construct(POWERED_RAIL, $meta, "PoweredRailBlock");
		$this->isFullBlock = false;		
		$this->isSolid = false;
		$this->hardness = 3.5;
		$this->breakTime = 0.7;
		$this->material = Material::$decoration;
	}
	
	public static function isSameRailWithPower(Level $level, $x, $y, $z, $a6, $a7, $a8){
		if($level->level->getBlockID($x, $y, $z) == static::$blockID){
			$meta = $level->level->getBlockDamage($x, $y, $z);
			$dir = $meta & 7;
			$axis = ($dir == 0 || $dir == 4 || $dir == 5) ? 0 : 1;
			if($axis === $a8){
				if($level->hasNeighborSignal($x, $y, $z)){
					return true;
				}
				return static::findPoweredRailSignal($level, $x, $y, $z, $meta, $a6, $a7 + 1);
			}
		}
		return false;
	}
	
	public static function findPoweredRailSignal(Level $level, $x, $y, $z, $a6, $a7, $a8){
		$v8 = $x;
		$v11 = $y;
		$v12 = $z;
		if($a8 > 7){
			return false;
		}
		$v13 = $a6 & 7;
		switch($a6 & 7){
			case 0:
				if($a7){
					$v12 = $z + 1;
				}else{
					$v12 = $z - 1;
				}
				$v14 = 1;
				$v13 = 0;
				break;
			case 1:
				if($a7){
					$v8 = $x - 1;
				}else{
					$v8 = $x + 1;
				}
				$v14 = 1;
				$v13 = 1;
				break;
			case 2:
				if($a7){
					$v8 = $x - 1;
					$v14 = 1;
					$v13 = 1;
					break;
				}
				$v8 = $x + 1;
				$v11 = $y + 1;
				$v14 = 0;
				$v13 = 1;
				return static::isSameRailWithPower($level, $v8, $v11, $v12, $a7, $a8, $v13) || ($v14 && static::isSameRailWithPower($level, $v8, $v11 - 1, $v12, $a7, $a8, $v13));
			case 3:
				if(!$a7){
					$v8 = $x + 1;
					$v14 = 1;
					$v13 = 1;
					break;
				}
				$v8 = $x - 1;
				$v11 = $y + 1;
				$v14 = 0;
				$v13 = 1;
				return static::isSameRailWithPower($level, $v8, $v11, $v12, $a7, $a8, $v13) || ($v14 && static::isSameRailWithPower($level, $v8, $v11 - 1, $v12, $a7, $a8, $v13));
			case 4:
				if($a7){
					$v12 = $z + 1;
					$v14 = 1;
					$v13 = 0;
					break;
				}
				$v12 = $z - 1;
				$v11 = $y + 1;
				$v14 = 0;
				$v13 = 0;
				break;
			case 5:
				if($a7){
					$v12 = $z + 1;
					$v11 = $y + 1;
					$v14 = 0;
					$v13 = 0;
					break;
				}
				$v12 = $z - 1;
				$v14 = 1;
				$v13 = 0;
				break;
			default:
				$v14 = 1;
				return static::isSameRailWithPower($level, $v8, $v11, $v12, $a7, $a8, $v13) || ($v14 && static::isSameRailWithPower($level, $v8, $v11 - 1, $v12, $a7, $a8, $v13));
		}
		return static::isSameRailWithPower($level, $v8, $v11, $v12, $a7, $a8, $v13) || ($v14 && static::isSameRailWithPower($level, $v8, $v11 - 1, $v12, $a7, $a8, $v13));
	}
	
	public static function updateState(Level $level, $x, $y, $z, $a6, $a7, $a8){
		$powered = $level->hasNeighborSignal($x, $y, $z)
			|| static::findPoweredRailSignal($level, $x, $y, $z, $a6, true, 0)
			|| static::findPoweredRailSignal($level, $x, $y, $z, $a6, false, 0);
		if($powered !== (($a6 & 8) != 0)){
			$level->fastSetBlockUpdateMeta($x, $y, $z, $a7 | ($powered ? 8 : 0), true);
			$level->updateNeighborsAt($x, $y - 1, $z, static::$blockID);
			if(($a7 - 2) >= 0 && ($a7 - 2) <= 3){
				$level->updateNeighborsAt($x, $y + 1, $z, static::$blockID);
			}
		}
	}
	
}
