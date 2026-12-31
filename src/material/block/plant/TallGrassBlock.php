<?php

class TallGrassBlock extends FlowableBlock{
	public static $names = [
		0 => "Dead Shrub",
		1 => "Tall Grass",
		2 => "Fern"
	];
	public static $blockID;
	public function __construct($meta = 1){
		parent::__construct(TALL_GRASS, $meta, "Tall Grass");
		$this->isReplaceable = true;
		$this->name = static::$names[$this->meta & 0x03] ?? "Tall Grass";
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->material = Material::$replaceable_plant;
	}

	public static function canSurvive(Level $level, $x, $y, $z){
		if($level->getRawBrightness($x, $y, $z) <= 7 || !$level->canSeeSky($x, $y, $z)) return false;
		$below = $level->level->getBlockID($x, $y - 1, $z);
		return $below === GRASS || $below === DIRT || $below === FARMLAND;
	}

	public static function checkAlive(Level $level, $x, $y, $z){
		if(self::canSurvive($level, $x, $y, $z)) return;
		if(mt_rand(0, 7) === 0) ServerAPI::request()->api->entity->drop(new Position($x + 0.5, $y, $z + 0.5, $level), BlockAPI::getItem(SEEDS, 0, 1));
		$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
	}
	
	public static function onRandomTick(Level $level, $x, $y, $z){
		self::checkAlive($level, $x, $y, $z);
	}
	
	public static function neighborChanged(Level $level, $x, $y, $z, $nX, $nY, $nZ, $oldID){
		self::checkAlive($level, $x, $y, $z);
	}
	
	public static function getAABB(Level $level, $x, $y, $z){
		return null;
	}
	
	public function getDrops(Item $item, Player $player){
		$drops = array();
		if($item->isShears()) $drops[] = array($this->id, $this->meta & 0x03, 1);
		elseif(mt_rand(0, 7) === 0) $drops[] = array(SEEDS, 0, 1);
		return $drops;
	}
	
	public function place(Item $item, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$down = $this->getSide(0);
		if($down->getID() == GRASS or $down->getID() == DIRT || $down->getID() == FARMLAND){
			$this->level->setBlock($block, $this, true, false, true);
			return true;
		} 
		return false;
	}

}
