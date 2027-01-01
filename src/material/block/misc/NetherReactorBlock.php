<?php

class NetherReactorBlock extends SolidBlock{
	public static $blockID;
	public static $enableReactor = true;
	public function __construct($meta = 0){
		parent::__construct(NETHER_REACTOR, $meta, "Nether Reactor");
		$this->isActivable = true;
		$this->hardness = 15;
		$this->breakTime = 3;
		$this->material = Material::$metal;
		$this->lightBlock = 255;
	}
	
	public static function allPlayersCloseToReactor(Level $level, $x, $y, $z){
		$xmin = $x - 5;
		$ymin = $y - 1;
		$xmax = $x + 5;
		$ymax = $y + 1;
		foreach($level->players as $player){
			$e = $player->entity;
			if($e->x < $xmin) return false;
			if($e->x > $xmax) return false;
			$v14 = $e->y - $e->getRidingHeight();
			if($v14 < $ymin) return false;
			if($v14 > $ymax) return false;
			if($e->z < ($z - 5)) return false;
			if($e->z > ($z + 5)) return false;
		}
		return true;
	}
	
	public static function canSpawnStartNetherReactor(Level $level, $x, $y, $z, Player $player){
		if(!self::allPlayersCloseToReactor($level, $x, $y, $z)){
			$player->sendChat("All players need to be close to the reactor.");
			return false;
		}
		if($y > 100){
			$player->sendChat("The nether reactor needs to be built lower down.");
			return false;
		}
		if($y <= 1){
			$player->sendChat("The nether reactor needs to be built higher up.");
			return false;
		}
		return true;
	}
	
	public static function setPhase(Level $level, $x, $y, $z, $phase){
		if($level->level->getBlockDamage($x, $y, $z) != $phase){
			$level->fastSetBlockUpdateMeta($x, $y, $z, $phase, false);
		}
	}
	
	public function onActivate(Item $item, Player $player){
		if(!NetherReactorBlock::$enableReactor) return false;
		if($player->gamemode === CREATIVE){
			return false;
		}
		$level = $this->level;
		$x = $this->x;
		$y = $this->y;
		$z = $this->z;
		if($level->level->getBlockDamage($x, $y, $z) != 0) return false;
		$pattern = new NetherReactorPattern();
		for($yy = 0; $yy != 3; ++$yy){
			for($v14 = 0; $v14 != 3; ++$v14){
				for($v12 = 0; $v12 != 3; ++$v12){
					$i = $level->level->getBlockID($x - 1 + $v14, $y - 1 + $yy, $z - 1 + $v12);
					if($i != $pattern->getTileAt($yy, $v14, $v12)){
						$player->sendChat("Not the correct pattern!");
						return false;
					}
				}
			}
		}
		if(self::canSpawnStartNetherReactor($level, $x, $y, $z, $player)){
			$player->sendChat("Active!");
			$api = ServerAPI::request()->api->tile;
			$te = $api->get(new Position($x, $y, $z, $level));
			if(!($te instanceof NetherReactorTile) || $te->class !== TILE_NETHER_REACTOR){
				$te = $api->add($level, TILE_NETHER_REACTOR, $x, $y, $z, [
					"id" => TILE_NETHER_REACTOR,
					"x" => $x,
					"y" => $y,
					"z" => $z,
				]);
			}
			if($te instanceof NetherReactorTile){
				$te->lightItUp($x, $y, $z);
			}
			return true;
		}
		return false;
	}
	
	public function onBreak(Item $item, Player $player){
		return $this->level->setBlock($this, new AirBlock(), true, true, true);
	}

	public function getDrops(Item $item, Player $player){
		if($item->getPickaxeLevel() >= 1){
			return [[NETHER_REACTOR, 0, 1]];
		}
		return [];
	}
}
