<?php

class SnowBlock extends SolidBlock{
	public static $blockID;
	public function __construct(){
		parent::__construct(SNOW_BLOCK, 0, "Snow Block");
		$this->hardness = 1;
		$this->breakTime = 0.2;
		$this->material = Material::$snow;
		$this->lightBlock = 255;
	}

	public static function onRandomTick(Level $level, $x, $y, $z){
		if($level->level->getBlockLight($x, $y, $z) > 11){
			for($i = 0; $i < 4; ++$i){
				$fx = $level->random->nextFloat() * 0.7 + 0.15;
				$fy = $level->random->nextFloat() * 0.7 + 0.15;
				$fz = $level->random->nextFloat() * 0.7 + 0.15;
				$vx = ($level->random->nextFloat() - $level->random->nextFloat()) * 0.1;
				$vz = ($level->random->nextFloat() - $level->random->nextFloat()) * 0.1;
				ServerAPI::request()->api->entity->dropRawPos($level, $x + $fx, $y + $fy, $z + $fz, BlockAPI::getItem(SNOWBALL, 0, 1), $vx, 0.2, $vz);
			}
			$level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
	}
	
	public function getDrops(Item $item, Player $player){
		return [
			[SNOWBALL, 0, 4],
		];
	}
	
}