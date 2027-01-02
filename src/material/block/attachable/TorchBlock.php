<?php

class TorchBlock extends FlowableBlock implements LightingBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(TORCH, $meta, "Torch");
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$decoration;
		$this->lightEmission = 14;
	}
	
	public function getMaxLightValue(){
		return 15;
	}
	
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	
	public static function isConnection(Level $level, $x, $y, $z){
		if($level->isSolidBlockingTile($x, $y, $z)){
			return true;
		}
		$id = $level->level->getBlockID($x, $y, $z);
		return $id === FENCE || $id === GLASS || $id === STONE_WALL;
	}
	
	public static function mayPlace(Level $level, $x, $y, $z){
		return $level->isSolidBlockingTile($x - 1, $y, $z) || $level->isSolidBlockingTile($x + 1, $y, $z) || $level->isSolidBlockingTile($x, $y, $z - 1) || $level->isSolidBlockingTile($x, $y, $z + 1) || self::isConnection($level, $x, $y - 1, $z);
	}
	
	public static function checkCanSurvive(Level $level, $x, $y, $z){
		if(self::mayPlace($level, $x, $y, $z)){
			return true;
		}
		if($level->level->getBlockID($x, $y, $z) === TORCH){
			ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(TORCH, 0, 1));
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
		return false;
	}
	
	public static function onPlace(Level $level, $x, $y, $z){
		if($level->level->getBlockDamage($x, $y, $z) == 0){
			if($level->isSolidBlockingTile($x - 1, $y, $z)){
				$level->fastSetBlockUpdateMeta($x, $y, $z, 1, false);
			}elseif($level->isSolidBlockingTile($x + 1, $y, $z)){
				$level->fastSetBlockUpdateMeta($x, $y, $z, 2, false);
			}elseif($level->isSolidBlockingTile($x, $y, $z - 1)){
				$level->fastSetBlockUpdateMeta($x, $y, $z, 3, false);
			}elseif($level->isSolidBlockingTile($x, $y, $z + 1)){
				$level->fastSetBlockUpdateMeta($x, $y, $z, 4, false);
			}elseif(self::isConnection($level, $x, $y - 1, $z)){
				$level->fastSetBlockUpdateMeta($x, $y, $z, 5, false);
			}
		}
		self::checkCanSurvive($level, $x, $y, $z);
	}
	
	public static function onRandomTick(Level $level, $x, $y, $z){
		if(!$level->level->getBlockDamage($x, $y, $z)){
			self::onPlace($level, $x, $y, $z);
		}
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		if(self::checkCanSurvive($level, $x, $y, $z)){
			$data = $level->level->getBlockDamage($x, $y, $z);
			$v14 = false;
			if(!$level->isSolidBlockingTile($x - 1, $y, $z)){
				$v14 = ($data == 1);
			}
			if(!$level->isSolidBlockingTile($x + 1, $y, $z) && $data == 2){
				$v14 = true;
			}
			if(!$level->isSolidBlockingTile($x, $y, $z - 1) && $data == 3){
				$v14 = true;
			}
			if(!$level->isSolidBlockingTile($x, $y, $z + 1) && $data == 4){
				$v14 = true;
			}
			if((!self::isConnection($level, $x, $y - 1, $z) && $data == 5) || $v14){
				$v16 = $level->level->getBlockDamage($x, $y, $z);
				ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(TORCH, 0, 1));
				$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
			}
		}
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if($face === 1 && self::isConnection($this->level, $block->x, $block->y - 1, $block->z)){
			$this->meta = 5;
		}elseif($face === 2 && $this->level->isSolidBlockingTile($block->x, $block->y, $block->z + 1)){
			$this->meta = 4;
		}elseif($face === 3 && $this->level->isSolidBlockingTile($block->x, $block->y, $block->z - 1)){
			$this->meta = 3;
		}elseif($face === 4 && $this->level->isSolidBlockingTile($block->x + 1, $block->y, $block->z)){
			$this->meta = 2;
		}elseif($face === 5 && $this->level->isSolidBlockingTile($block->x - 1, $block->y, $block->z)){
			$this->meta = 1;
		}else{
			$this->meta = 0;
		}
		if(!self::mayPlace($this->level, $block->x, $block->y, $block->z)){
			return false;
		}
		$this->level->setBlock($block, $this, true, false, true);
		return true;
	}
	
	public function getDrops(Item $item, Player $player){
		return array(
			array($this->id, 0, 1),
		);
	}
}
