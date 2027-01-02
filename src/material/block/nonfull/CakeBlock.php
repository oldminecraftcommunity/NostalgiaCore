<?php

class CakeBlock extends TransparentBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(CAKE_BLOCK, 0, "Cake Block");
		$this->isFullBlock = false;
		$this->isActivable = true;
		$this->meta = $meta & 0x07;
		$this->hardness = 2.5;
		$this->breakTime = 0.5;
		$this->material = Material::$cake;
	}
	
	public static function getCollisionBoundingBoxes(Level $level, $x, $y, $z, Entity $entity){
		$data = $level->level->getBlockDamage($x, $y, $z);
		return [new AxisAlignedBB($x + (2*$data + 1) * 0.0625, $y, $z + 0.0625, $x + 0.9375, $y + 0.5, $z + 0.9375)];
	}
	
	public static function updateShape(Level $level, $x, $y, $z){
		[$id, $data] = $level->level->getBlock($x, $y, $z);
		
		StaticBlock::setBlockBounds($id, (2 * $data + 1) * 0.0625, 0.0, 0.0625, 0.9375, 0.5, 0.9375);
	}
	
	public static function canSurvive(Level $level, $x, $y, $z){
		return $level->getMaterial($x, $y - 1, $z)->isSolid;
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face !== 1 || !self::canSurvive($this->level, $block->x, $block->y, $block->z)){
			return false;
		}
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if(!self::canSurvive($level, $x, $y, $z)){
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}
	
	public function getDrops(Item $item, Player $player){
		return array();
	}
	
	public function onActivate(Item $item, Player $player){
		if(($player->gamemode & 0x01) === 0x00 && $player->entity instanceof Entity && $player->entity->health > 0 && $player->entity->health < 20){
			$player->foodData->eat(2);
			$v9 = $this->meta + 1;
			if($v9 <= 5){
				$this->level->fastSetBlockUpdateMeta($this->x, $this->y, $this->z, $v9, false);
			}else{
				$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, 0, 0, true);
			}
		}
		return true;
	}
}