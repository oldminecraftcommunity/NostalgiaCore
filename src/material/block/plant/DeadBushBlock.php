<?php

class DeadBushBlock extends FlowableBlock{
	public static $blockID;
	public function __construct(){
		parent::__construct(DEAD_BUSH, 0, "Dead Bush");
		//$this->isReplaceable = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$replaceable_plant;
	}
	
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	
	public static function canSurvive(Level $level, $x, $y, $z){
		if($level->getRawBrightness($x, $y, $z) <= 7 || !$level->canSeeSky($x, $y, $z)) return false;
		return $level->level->getBlockID($x, $y - 1, $z) === SAND;
	}

	public static function checkAlive(Level $level, $x, $y, $z){
		if(self::canSurvive($level, $x, $y, $z)) return;
		
		$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
	}
	
	public static function onRandomTick(Level $level, $x, $y, $z){
		self::checkAlive($level, $x, $y, $z);
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		self::checkAlive($level, $x, $y, $z);
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0);
		if($down->getID() == 12){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		} 
		return false;
	}
	
	public function getDrops(Item $item, Player $player){
		if($item->isShears()){
			return [
				[DEAD_BUSH, 0, 1],
			];
		}
			
		return [];
	}
}