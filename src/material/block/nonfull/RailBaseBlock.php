<?php

abstract class RailBaseBlock extends FlowableBlock
{
	public static $canRotate = false;
	
	public static function isRailBlock(Level $l, $x, $y, $z){
		$id = $l->level->getBlockID($x, $y, $z);
		return $id === POWERED_RAIL || $id === RAIL;
	}
	
	public static function isRailID($id){
		return $id == POWERED_RAIL || $id == RAIL;
	}
	
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0);
		if($down->getID() !== AIR and $down instanceof SolidBlock){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	
	public static function onPlace(Level $level, $x, $y, $z){
		static::updateDir($level, $x, $y, $z, true);
		if(static::$canRotate){
			static::neighborChanged($level, $x, $y, $z, $x, $y, $z, static::$blockID);
		}
	}
	
	public static function updateDir(Level $level, $x, $y, $z, $a6){
		$v10 = new RailLogic($level, $x, $y, $z);
		$hasNeighborSignal = $level->hasNeighborSignal($x, $y, $z);
		$v10->place($hasNeighborSignal, $a6);
	}
	
	public static function updateState(Level $level, $x, $y, $z, $a6, $a7, $a8){}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		$v15 = $level->level->getBlockDamage($x, $y, $z);
		$v14 = $v15;
		if(static::$canRotate) $v15 &= 7;
		$v16 = !$level->isTopSolidBlocking($x, $y - 1, $z);
		$v18 = $x;
		$v19 = $y;
		$v20 = $z;
		$check = false;
		switch($v15){
			case 2:
				$v18 = $x + 1;
				$check = true;
				break;
			case 3:
				$v18 = $x - 1;
				$check = true;
				break;
			case 4:
				$v20 = $z - 1;
				$check = true;
				break;
			case 5:
				$v20 = $z + 1;
				$check = true;
				break;
		}
		if(($check && !$level->isTopSolidBlocking($v18, $v19, $v20)) || $v16){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(static::$blockID, $v14, 1));
			return;
		}
		static::updateState($level, $x, $y, $z, $v14, $v15, $oldID);
	}
}
