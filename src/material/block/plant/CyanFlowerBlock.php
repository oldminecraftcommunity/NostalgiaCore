<?php

class CyanFlowerBlock extends FlowableBlock{
	public static $blockID;
	public function __construct(){
		parent::__construct(CYAN_FLOWER, 0, "Cyan Flower");
		$this->isActivable = true;
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$plant;
	}
	
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}

	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0);
		if($down->getID() === GRASS or $down->getID() === DIRT or $down->getID() === FARMLAND){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		}
		return false;
	}


	public static function canSurvive(Level $level, $x, $y, $z){
		if($level->getRawBrightness($x, $y, $z) <= 7 || !$level->canSeeSky($x, $y, $z)) return false;
		$below = $level->level->getBlockID($x, $y - 1, $z);
		return $below === GRASS || $below === DIRT || $below === FARMLAND;
	}

	public static function checkAlive(Level $level, $x, $y, $z){
		if(self::canSurvive($level, $x, $y, $z)) return;
		ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(CYAN_FLOWER, 0, 1));
		$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
	}
	
	public static function onRandomTick(Level $level, $x, $y, $z){
		self::checkAlive($level, $x, $y, $z);
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		self::checkAlive($level, $x, $y, $z);
	}

	
	
	public function onActivate(Item $item, Player $player){
		if($item->getID() === DYE and $item->getMetadata() === 0x0F){
			$random = new Random();
			self::placeFlowers($this->level, new Vector3($this->x, $this->y, $this->z), $random, $random->nextRange(2, 5), 2);
			$player->consumeSingleItem(send:true);
			return true;
		}
		return false;
	}

	public static function placeFlowers(Level $level, Vector3 $pos, Random $random, $count, $radius){
		for($c = 0; $c < $count; ++$c){
			$x = $random->nextRange($pos->x - $radius, $pos->x + $radius);
			$z = $random->nextRange($pos->z - $radius, $pos->z + $radius);
			for($y = $pos->y - 2; $y <= $pos->y + 2; ++$y){
				if($level->level->getBlockID($x, $y + 1, $z) === AIR and $level->level->getBlockID($x, $y, $z) === GRASS){
					$changeFlower = $random->nextRange(1, 7);
					if($changeFlower === 1){
						$t = BlockAPI::get(DANDELION, 0);
					} else {
						$t = BlockAPI::get(CYAN_FLOWER, 0);
					}
					$level->setBlockRaw(new Vector3($x, $y + 1, $z), $t);
					break;
				}
			}
		}
	}
}