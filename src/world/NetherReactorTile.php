<?php

class NetherReactorTile extends Tile
{
	public $isInitialized = 0;
	public $hasFinished = 0;
	public $field_60 = 0;
	public $progress = 0;
	
	public function __construct(Level $level, $id, $class, $x, $y, $z, $data = []){
		parent::__construct($level, $id, $class, $x, $y, $z, $data);
		$this->isInitialized = (int) ($this->data["IsInitialized"] ?? 0);
		if($this->isInitialized){
			$this->progress = (int) ($this->data["Progress"] ?? 0);
			$this->hasFinished = (int) ($this->data["HasFinished"] ?? 0);
			$this->field_60 = (int) ($this->data["Wave"] ?? 0);
			if(!$this->hasFinished) $this->level->setNightMode(1);
			$this->scheduleUpdate();
		}
	}

	private function scheduleUpdate(){
		$this->server->schedule($this->hasFinished ? 20 : 1, [$this, "update"]);
	}

	public function close(){
		if(!$this->closed && $this->isInitialized && !$this->hasFinished){
			$this->level->setNightMode(0);
		}
		parent::close();
	}
	
	public function saveState(){
		$this->data["IsInitialized"] = $this->isInitialized;
		$this->data["Progress"] = $this->progress;
		$this->data["HasFinished"] = $this->hasFinished;
		$this->data["Wave"] = $this->field_60;
	}
	
	public function setTile($x, $y, $z, $id){
		$this->level->fastSetBlockUpdate($x, $y, $z, $id, 0, true);
	}
	
	public function getNumEnemiesPerLevel($a2){
		if($a2 == 0) return 3;
		if($a2 <= 3) return 2;
		if($a2 <= 5){
			return $this->level->random->nextInt(2);
		}
		$this->level->random->genRandInt();
		return 0;
	}
	public function getNumItemsPerLevel($a2){
		if($a2 == 0) return 9;
		if($a2 <= 3) return 15;
		$v3 = $a2 <= 7 ? ($this->level->random->nextInt(42) - 4) : ($this->level->random->nextInt(27) - 2);
		return $v3 < 0 ? 0 : $v3;
	}
	public function getSpawnPosition($x, $y, $z){
		$v10 = $x + $this->level->random->nextFloat() * $y;
		$v12 = $this->level->random->nextFloat() * M_PI * 2;
		$v13 = $this->x + sin($v12) * $v10;
		$v14 = $z + $this->y;
		$v15 = $this->z + cos($v12) * $v10;
		return [$v13, $v14, $v15];
	}
	public function spawnEnemy(){
		$level = $this->level;
		$v3 = MobFactory::CreateMob(36, $level);
		if($v3 === null) return;
		$v6 = $this->getSpawnPosition(3, 4, -1);
		while($v6[0] < 0.0 || $v6[2] < 0.0 || $v6[0] >= 256.0 || $v6[2] >= 256.0){
			$v6 = $this->getSpawnPosition(3, 4, -1);
		}
		MobSpawner::addMob($level, $v3, $v6[0], $v6[1], $v6[2], 0, 0, true);
	}
	public function getLowOddsSpawnItem(){
		$this->level->random->genRandInt();
		$lowOddsSpawnItems = [ARROW, BED, BONE, BOOK, BOW, BOWL, FEATHER, PAINTING, WOODEN_DOOR];
		return [$lowOddsSpawnItems[$this->level->random->nextInt(9)], 1];
	}
	public function getSpawnItem(){
		switch($this->level->random->nextInt(9)){
			case 0:
				return [GLOWSTONE_DUST, 3];
			case 1:
				return [MELON_SEEDS, 1];
			case 2:
				return [BROWN_MUSHROOM, 1];
			case 3:
				return [RED_MUSHROOM, 1];
			case 4:
				return [SUGARCANE, 1];
			case 5:
				return [CACTUS, 1];
			case 6:
				return [NETHER_QUARTZ, 4];
			case 7:
				return [PUMPKIN_SEEDS, 1];
			default:
				return $this->getLowOddsSpawnItem();
		}
	}
	public function spawnItem(){
		$v5 = $this->getSpawnPosition(3.0, 4.0, -1.0);
		while($v5[0] < 0.0 || $v5[2] < 0.0 || $v5[0] >= 256.0 || $v5[2] >= 256.0){
			$v5 = $this->getSpawnPosition(3.0, 4.0, -1.0);
		}
		[$id, $count] = $this->getSpawnItem();
		$api = ServerAPI::request()->api->entity;
		$v4 = $api->add($this->level, ENTITY_ITEM, ENTITY_ITEM_TYPE, [
			"x" => $v5[0],
			"y" => $v5[1],
			"z" => $v5[2],
			"item" => BlockAPI::getItem($id, 0, $count),
			"itemID" => $id,
			"meta" => 0,
			"stack" => $count,
		]);
		$v4->delayBeforePickup = 10;
		$api->spawnToAll($v4);
	}
	public function spawnItems($cnt){
		for($i = 0; $i < $cnt; ++$i){
			$this->spawnItem();
		}
	}
	public static function checkLevelChange($a2){
		$levels = [0xA, 0xD, 0x14, 0x16, 0x19, 0x1E, 0x22, 0x24, 0x26, 0x28];
		return in_array($a2, $levels, true);
	}
	public function clearDomeSpace($x, $y, $z){
		for($xo = -12; $xo != 13; ++$xo){
			for($yo = -3; $yo != 40; ++$yo){
				for($zo = -12; $zo != 13; ++$zo){
					if($yo > 2 || $xo < -1 || $xo > 1 || $zo < -1 || $zo > 1){
						$this->setTile($xo + $x, $yo + $y, $zo + $z, 0);
					}
				}
			}
		}
	}
	public function turnLayerToGlowingObsidian($layerY, $layerId){
		$pattern = new NetherReactorPattern();
		for($x = -1; $x != 2; ++$x){
			for($z = -1; $z != 2; ++$z){
				if($pattern->getTileAt($layerY, $x + 1, $z + 1) == $layerId){
					$this->setTile($x + $this->x, $this->y - 1 + $layerY, $z + $this->z, GLOWING_OBSIDIAN);
				}
			}
		}
	}
	public function tickGlowingRedstoneTransformation($a2){
		switch($a2){
			case 2:
				$this->turnLayerToGlowingObsidian(0, COBBLESTONE);
				break;
			case 3:
				$this->turnLayerToGlowingObsidian(1, COBBLESTONE);
				break;
			case 4:
				$this->turnLayerToGlowingObsidian(2, COBBLESTONE);
				break;
			case 7:
				$this->turnLayerToGlowingObsidian(0, GOLD_BLOCK);
				break;
			case 8:
				$this->turnLayerToGlowingObsidian(1, GOLD_BLOCK);
				break;
			case 9:
				$this->turnLayerToGlowingObsidian(2, GOLD_BLOCK);
				break;
		}
	}
	public function turnGlowingObsidianLayerToObsidian($a2){
		for($i = -1; $i != 2; ++$i){
			for($j = -1; $j != 2; ++$j){
				if($this->level->level->getBlockID($i + $this->x, $this->y - 1 + $a2, $j + $this->z) != NETHER_REACTOR){
					$this->setTile($i + $this->x, $this->y - 1 + $a2, $j + $this->z, OBSIDIAN);
				}
			}
		}
	}
	public function buildHollowedVolume($x, $y, $z, $a5, $a6, $a7, $a8){
		for($v10 = 0; $v10 < $a6; ++$v10){
			for($i = -$a5; $i <= $a5; ++$i){
				for($j = -$a5; $j <= $a5; ++$j){
					if($i == -$a5 || $i == $a5 || $j == -$a5 || $j == $a5){
						$v13 = $a7;
						$this->setTile($i + $x, $y + $v10, $j + $z, $v13);
					}elseif($v10 > 2 || $i < -1 || $i > 1 || $j < -1 || $j > 1){
						$v13 = $a8;
						$this->setTile($i + $x, $y + $v10, $j + $z, $v13);
					}
				}
			}
		}
	}
	public function buildFloorVolume($x, $y, $z, $r, $h, $id){
		for($yo = 0; $yo < $h; ++$yo){
			for($xo = -$r; $xo <= $r; ++$xo){
				for($zo = -$r; $zo <= $r; ++$zo){
					$this->setTile($xo + $x, $yo + $y, $zo + $z, $id);
				}
			}
		}
	}
	public function isEdge($x, $y, $z){
		return $x == -$y || $x == $y || $z == -$y || $z == $y;
	}
	public function buildCrockedRoofVolume($a2, $x, $y, $z, $radius, $height, $id){
		for($xo = -$radius; $xo <= $radius; ++$xo){
			for($zo = -$radius; $zo <= $radius; ++$zo){
				$v10 = $a2 ? (-$xo - $zo) : ($zo + $xo);
				$h = $height + intdiv($v10, 2) + $radius;
				for($v11 = 0; $v11 < $radius + $height + $radius; ++$v11){
					if($h >= $v11){
						if($this->isEdge($xo, $radius, $zo) || $h == $v11){
							$this->setTile($xo + $x, $v11 + $y, $zo + $z, $id);
						}
					}
				}
			}
		}
	}
	public function buildDome($x, $y, $z){
		$this->buildFloorVolume($x, $y - 3, $z, 8, 2, NETHERRACK);
		$this->buildHollowedVolume($x, $y - 1, $z, 8, 4, NETHERRACK, 0);
		$this->buildFloorVolume($x, $y + 3, $z, 8, 1, NETHERRACK);
		$this->buildCrockedRoofVolume(false, $x, $y + 4, $z, 8, 1, NETHERRACK);
		$this->buildCrockedRoofVolume(true, $x, $y + 5, $z, 5, 8, NETHERRACK);
		$this->buildCrockedRoofVolume(false, $x, $y + 11, $z, 3, 14, NETHERRACK);
	}
	public function lightItUp($x, $y, $z){
		if($this->isInitialized) return;
		$this->field_60 = 0;
		NetherReactorBlock::setPhase($this->level, $x, $y, $z, 1);
		$this->isInitialized = 1;
		$this->buildDome($x, $y, $z);
		$this->level->setNightMode(1);
		$this->saveState();
		$this->scheduleUpdate();
	}
	public function deterioateCrockedRoofVolume($a2, $a3, $a4, $a5, $a6, $a7, $a8){
		for($i = -$a6; $i <= $a6; ++$i){
			for($j = -$a6; $j <= $a6; ++$j){
				$v10 = $a2 ? (-$i - $j) : ($j + $i);
				$v13 = intdiv($v10, 2) + $a7 + $a6;
				for($k = 0; $k < $a7 + $a6 + $a6; ++$k){
					if($v13 >= $k && $this->isEdge($i, $a6, $j) && (($this->level->random->genRandInt() & 3) == 0)){
						$this->setTile($i + $a3, $k + $a4, $j + $a5, $a8);
					}
				}
			}
		}
	}
	public function deterioateHollowedVolume($x, $y, $z, $radius, $height, $id){
		for($v9 = 0; $v9 < $height; ++$v9){
			for($xo = -$radius; $xo <= $radius; ++$xo){
				for($zo = -$radius; $zo <= $radius; ++$zo){
					if($xo == -$radius || $xo == $radius || $zo == -$radius || $zo == $radius){
						if($this->level->random->nextInt(3) == 0){
							$this->setTile($xo + $x, $y + $v9, $zo + $z, $id);
						}
					}
				}
			}
		}
	}
	public function deterioateDome($x, $y, $z){
		$this->deterioateHollowedVolume($x, $y - 1, $z, 8, 5, 0);
		$this->deterioateCrockedRoofVolume(false, $x, $y + 4, $z, 8, 1, 0);
		$this->deterioateCrockedRoofVolume(true, $x, $y + 5, $z, 5, 8, 0);
		$this->deterioateCrockedRoofVolume(false, $x, $y + 11, $z, 3, 14, 0);
	}
	public function finishReactorRun(){
		NetherReactorBlock::setPhase($this->level, $this->x, $this->y, $this->z, 2);
		$this->level->setNightMode(0);
		$this->hasFinished = 1;
		$this->deterioateDome($this->x, $this->y, $this->z);
		for($i = $this->x - 1; $i <= $this->x + 1; ++$i){
			for($j = $this->y - 1; $j <= $this->y + 1; ++$j){
				for($k = $this->z - 1; $k <= $this->z + 1; ++$k){
					if($i != $this->x || $j != $this->y || $k != $this->z){
						$this->setTile($i, $j, $k, OBSIDIAN);
					}
				}
			}
		}
		$this->saveState();
	}
	public function killPigZombies(){
		$bb = (new AxisAlignedBB($this->x, $this->y, $this->z, $this->x, $this->y, $this->z))->grow(40, 40, 40);
		foreach($this->level->getEntitiesInAABB($bb) as $e){
			if($e->getEntityTypeId() == 36){
				$e->close();
			}
		}
	}
	public function playersAreCloseBy(){
		$bb = (new AxisAlignedBB($this->x, $this->y, $this->z, $this->x, $this->y, $this->z))->grow(40, 40, 40);
		foreach($this->level->getEntitiesInAABB($bb) as $e){
			if($e->isPlayer() && !$e->dead && $e->distanceSquared($this) < 40 * 40){
				return true;
			}
		}
		return false;
	}
	public function numOfFreeEnemySlots(){
		$bb = (new AxisAlignedBB($this->x, $this->y, $this->z, $this->x, $this->y, $this->z))->grow(7, 7, 7);
		$v2 = 0;
		foreach($this->level->getEntitiesInAABB($bb) as $p){
			if($p->getEntityTypeId() == 36 && !$p->dead){
				++$v2;
			}
		}
		return 3 - $v2;
	}
	public function trySpawnPigZombies($a2, $a3){
		if($this->server->difficulty){
			$v6 = 3 - $this->numOfFreeEnemySlots();
			if($v6 < $a2){
				$v7 = $a2 - $v6;
				for($i = 0; $i < $a3 && $i != $v7; ++$i){
					$this->spawnEnemy();
				}
			}
		}
	}
	public function update(){
		if($this->closed || !$this->isInitialized){
			return false;
		}
		if($this->hasFinished && !$this->level->level->isChunkLoaded($this->x >> 4, $this->z >> 4)){
			$this->scheduleUpdate();
			return true;
		}
		if($this->progress < 0 || $this->level->getTile($this->x, $this->y, $this->z) != NETHER_REACTOR){
			$this->close();
			return false;
		}
		if($this->hasFinished){
			if($this->playersAreCloseBy()){
				$this->trySpawnPigZombies(2, 3);
			}else{
				$this->killPigZombies();
			}
		}else{
			$v3 = $this->progress + 1;
			$this->progress = $v3;
			if(!($v3 % 20)){
				$v4 = (int) ($v3 / 20);
				if($v4 <= 9){
					$this->tickGlowingRedstoneTransformation($v4);
				}
				if(($v4 - 43) >= 0 && ($v4 - 43) <= 2){
					$this->turnGlowingObsidianLayerToObsidian(45 - $v4);
				}
				if(self::checkLevelChange((int) ($this->progress / 20))){
					$v5 = ++$this->field_60;
					$this->spawnItems($this->getNumItemsPerLevel($v5));
					$this->trySpawnPigZombies(3, $this->getNumEnemiesPerLevel($this->field_60));
				}
			}
			if($this->progress > 920){
				$this->finishReactorRun();
			}
		}
		$this->saveState();
		$this->scheduleUpdate();
		return true;
	}
}
