<?php

class TNTBlock extends SolidBlock{
	public static $blockID;
	public function __construct(){
		parent::__construct(TNT, 0, "TNT");
		$this->hardness = 0;
		$this->breakTime = 0;
		$this->isActivable = true;
		$this->material = Material::$explosive;
		$this->lightBlock = 255;
	}
	
	public static function prime(Level $level, $x, $y, $z){
		$data = ["x" => $x + 0.5, "y" => $y, "z" => $z + 0.5, "power" => 3, "fuse" => 80];
		$level->fastSetBlockUpdate($x, $y, $z, AIR, 0, true);
		$entities = ServerAPI::request()->api->entity;
		$entities->spawnToAll($entities->add($level, ENTITY_OBJECT, OBJECT_PRIMEDTNT, $data));
	}

	public function onActivate(Item $item, Player $player){
		if($item->getID() === FLINT_STEEL){
			$item->hurtAndBreak(1, $player);
			self::prime($this->level, $this->x, $this->y, $this->z);
			return true;
		}
		return false;
	}
}
