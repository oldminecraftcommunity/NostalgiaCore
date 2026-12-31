<?php

class SnowLayerBlock extends FlowableBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(SNOW_LAYER, $meta, "Snow Layer");
		$this->isReplaceable = true;
		$this->isSolid = false;
		$this->isFullBlock = false;
		$this->hardness = 0.5;
		$this->breakTime = 0.1;
		$this->material = Material::$topSnow;
	}
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	public static function mayPlace(Level $level, $x, $y, $z){
		$id = $level->level->getBlockID($x, $y - 1, $z);
		if($id <= 0 || !StaticBlock::getIsFullBlock($id)){
			return false;
		}
		return $level->getMaterial($x, $y - 1, $z)->blocksMotion();
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if(self::mayPlace($this->level, $block->x, $block->y, $block->z)){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if(!self::mayPlace($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}

	public static function onRandomTick(Level $level, $x, $y, $z){
		if($level->level->getBlockLight($x, $y, $z) > 11){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}
	
	public function getDrops(Item $item, Player $player){
		return array(
			array(SNOWBALL, 0, 1),
		);
	}
}