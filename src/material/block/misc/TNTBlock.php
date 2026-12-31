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
	
	public static function destroy(Level $level, $x, $y, $z, $meta = 0){
		if(($meta & 1) != 0){
			$v9 = (mt_rand() / mt_getrandmax() * M_PI) * 2 * (M_PI / 180);
			$data = array(
				"x" => $x + 0.5,
				"y" => $y + 0.5,
				"z" => $z + 0.5,
				"speedX" => sin($v9) * -0.02,
				"speedY" => 0.2,
				"speedZ" => cos($v9) * -0.02,
				"power" => 3.1,
				"fuse" => 80
			);
			$e = ServerAPI::request()->api->entity->add($level, ENTITY_OBJECT, OBJECT_PRIMEDTNT, $data);
			ServerAPI::request()->api->entity->spawnToAll($e);
			return $e;
		}
		return null;
	}
	
	public static function wasExploded(Level $level, $x, $y, $z){
		//Ported from TntTile::wasExploded (MCPE 0.8.1)
		$e = self::destroy($level, $x, $y, $z, 1);
		if($e instanceof Entity){
			$v8 = intdiv(80, 4);
			$e->data["fuse"] = mt_rand(0, $v8 - 1) + intdiv(80, 8);
			$e->updateMetadata();
		}
	}
	
	public function onActivate(Item $item, Player $player){
		if($item->getID() === FLINT_STEEL){
			$item->hurtAndBreak(1, $player);
			self::destroy($this->level, $this->x, $this->y, $this->z, 1);
			$this->level->fastSetBlockUpdate($this->x, $this->y, $this->z, 0, 0, true);
			return true;
		}
		return false;
	}
}