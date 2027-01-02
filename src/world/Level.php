<?php

class Level{
	public static $disableEmojisOnSigns = true;
	/**
	 * @var Config
	 */
	public $entities;
	/**
	 * This is an array of entities in this world. 
	 * @var Entity[]
	 */
	public $entityList;
	
	public $entityListPositioned = [];
	public $entitiesInLove = [];
	
	/**
	 * @var Player[]
	 */
	public $players = [];
	
	public $tiles, $blockUpdates, $nextSave, $level, $mobSpawner, $totalMobsAmount = 0;
	/**
	 * @var MTRandom
	 */
	public $random;
	public $spawnAnimals = 1, $spawnMonsters = 1;
	public $skyDarken = 0;
	public $nightMode = 0;
	public $biomeSource = null;
	private static $_D6E4DF90 = 0;
	private $time, $startCheck, $startTime, $server, $name, $usedChunks, $changedBlocks, $changedCount, $stopTime;
	
	public $randInt1, $randInt2;
	public $queuedBlockUpdates = [];
	
	public $forceDisableBlockQueue = false;
	public $isDecorating = false;
	public $instantLiquidTicks = null;
	
	public static $randomUpdateBlocks = [
		FIRE => true,
		FARMLAND => true,
		GLOWING_REDSTONE_ORE => true,
		BEETROOT_BLOCK => true,
		SAPLING => true,
		CACTUS => true,
		CARROT_BLOCK => true,
		MELON_STEM => true,
		POTATO_BLOCK => true,
		PUMPKIN_STEM => true,
		SUGARCANE_BLOCK => true,
		WHEAT_BLOCK => true,
		DIRT => true,
		GRASS => true,
		LEAVES => true,
		SNOW_LAYER => true,
		ICE => true,
		RED_MUSHROOM => true,
		BROWN_MUSHROOM => true,
		TORCH => true,
		TALL_GRASS => true,
		DEAD_BUSH => true,
		DANDELION => true,
		ROSE => true,
		SNOW_BLOCK => true
	];
	
	public function __construct(PMFLevel $level, Config $entities, Config $tiles, Config $blockUpdates, $name){
		$this->server = ServerAPI::request();
		$this->level = $level;
		$this->level->level = $this;
		$this->entityList = [];
		$this->entities = $entities;
		$this->tiles = $tiles;
		$this->blockUpdates = $blockUpdates;
		$this->startTime = $this->time = (int) $this->level->getData("time");
		$this->nextSave = $this->startCheck = microtime(true);
		$this->nextSave += 90;
		$this->stopTime = false;
		$this->server->schedule(15, [$this, "checkThings"], [], true);
		$this->server->schedule(20 * 13, [$this, "checkTime"], [], true);
		$this->name = $name;
		$this->usedChunks = [];
		$this->changedBlocks = [];
		$this->changedCount = [];
		$this->mobSpawner = new MobSpawner($this);
		$this->randInt1 = 0x283AE83;
		$this->randInt2 = 0x3C6EF35F;
		$this->random = new MTRandom(1);
		$this->skyDarken = 0;
	}

	public function close(){
		if(isset($this->level)){
			$this->save(true, true, true, true);
			$this->server->api->block->removeAllBlockUpdates($this);
			foreach($this->server->api->player->getAll($this) as $player){
				$player->teleport($this->server->spawn);
			}
			foreach($this->entityList as $entity){
				if($entity->class !== ENTITY_PLAYER){
					$entity->close();
				}
			}
			foreach($this->server->api->tile->getAll($this) as $tile){
				$tile->close();
			}
			$this->level->close();
			unset($this->level);
		}
		unset($this->mobSpawner->level);
	}
	
	public function isTopSolidBlocking($x, $y, $z){
		$idmeta = $this->level->getBlock($x, $y, $z);
		$id = $idmeta[0];
		$meta = $idmeta[1];
		if($id == 0) return false;
		if(StaticBlock::getIsTransparent($id)) return false;
		
		return true;
	}

	public function rayTraceBlocks(Vector3 $start, Vector3 $end){
		
		$par3 = false; //TODO move to params?
		$par4 = true;
		
		$xStart = floor($start->x);
		$yStart = floor($start->y);
		$zStart = floor($start->z);
		$xEnd = floor($end->x);
		$yEnd = floor($end->y);
		$zEnd = floor($end->z);
		
		[$startID, $startMeta] = $this->level->getBlock($xStart, $yStart, $zStart);
		$block = StaticBlock::getBlock($startID);

		//$block::updateShape($this, $xStart, $yStart, $zStart); //TODO better way to do it
		$aabb = $block::getAABB($this, $xStart, $yStart, $zStart);
		if($startID > 0 && $aabb != null){ //TODO also block::canColideCheck
			$v14 = $block::clip($this, $xStart, $yStart, $zStart, $start, $end);
			if($v14 != null) return $v14;
		}
		
		for($i = 0; $i <= 200; ++$i){
			
			if(is_nan($start->x) || is_nan($start->y) || is_nan($start->z) || ($xStart == $xEnd && $yStart == $yEnd && $zStart == $zEnd)){ //also add checks for nan?
				return null;
			}
			
			$v39 = $v40 = $v41 = true;
			$v15 = $v17 = $v19 = 999.0; //nice mojang
			
			if($xEnd > $xStart) $v15 = $xStart + 1;
			elseif($xEnd < $xStart) $v15 = $xStart;
			else $v39 = false;
			
			if($yEnd > $yStart) $v17 = $yStart + 1;
			elseif($yEnd < $yStart) $v17 = $yStart;
			else $v40 = false;
			
			if($zEnd > $zStart) $v19 = $zStart + 1;
			elseif($zEnd < $zStart) $v19 = $zStart;
			else $v41 = false;
			
			$v21 = $v23 = $v25 = 999.0; //nice mojang x2
			$v27 = $end->x - $start->x;
			$v29 = $end->y - $start->y;
			$v31 = $end->z - $start->z;
			
			if($v39) $v21 = $v27 == 0 ? ($v15 - $start->x)*INF : ($v15 - $start->x) / $v27;
			if($v40) $v23 = $v29 == 0 ? ($v17 - $start->y)*INF : ($v17 - $start->y) / $v29;
			if($v41) $v25 = $v31 == 0 ? ($v19 - $start->z)*INF : ($v19 - $start->z) / $v31;
			
			if($v21 < $v23 && $v21 < $v25){
				$v42 = $xEnd > $xStart ? 4 : 5;
				
				$start->x = $v15;
				$start->y += $v29 * $v21;
				$start->z += $v31 * $v21;
			}elseif($v23 < $v25){
				$v42 = $yEnd > $yStart ? 0 : 1;
				
				$start->x += $v27 * $v23;
				$start->y = $v17;
				$start->z += $v31 * $v23;
			}else{
				$v42 = $zEnd > $zStart ? 2 : 3;
				
				$start->x += $v27 * $v25;
				$start->y += $v29 * $v25;
				$start->z = $v19;
			}
			
			$xStart = floor($start->x);
			if($v42 == 5) --$xStart;
			
			$yStart = floor($start->y);
			if($v42 == 1) --$yStart;
			
			$zStart = floor($start->z);
			if($v42 == 3) --$zStart;
			
			[$blockID, $blockMeta] = $this->level->getBlock($xStart, $yStart, $zStart);
			$block = StaticBlock::getBlock($blockID);

			$aabb = $block::getAABB($this, $xStart, $yStart, $zStart);
			if($blockID > 0 && $aabb != null){ //TODO also block::canColideCheck
				$v38 = $block::clip($this, $xStart, $yStart, $zStart, $start, $end);
				if($v38 != null) return $v38;
			}
		}
		
		return null;
	}
	 
	public function isLavaInBB($aabb){
		$minX = floor($aabb->minX);
		$maxX = floor($aabb->maxX + 1);
		$minY = floor($aabb->minY);
		$maxY = floor($aabb->maxY + 1);
		$minZ = floor($aabb->minZ);
		$maxZ = floor($aabb->maxZ + 1);
		
		for($x = $minX; $x < $maxX; ++$x){
			for($y = $minY; $y < $maxY; ++$y){
				for($z = $minZ; $z < $maxZ; ++$z){
					$blockId = $this->level->getBlockID($x, $y, $z);
					
					if($blockId == LAVA || $blockId == STILL_LAVA) return true;
				}
			}
		}
		
		return false;
	}
	
	public function isSolidBlockingTile($x, $y, $z){
		$id = $this->level->getBlockID($x, $y, $z);
		if($id <= 0){
			return false;
		}
		$material = StaticBlock::$material[$id] ?? null;
		if($material === null) $material = Material::$air;
		if($material->isSolidBlocking()){
			return StaticBlock::$isCubeShaped[$id] ?? true;
		}
		return false;
	}
	
	public function getSignal($x, $y, $z, $side){
		if($this->isSolidBlockingTile($x, $y, $z)){
			return $this->hasDirectSignal($x, $y, $z);
		}
		$id = $this->level->getBlockID($x, $y, $z);
		if($id > 0){
			return StaticBlock::getBlock($id)::getSignal($this, $x, $y, $z, $side);
		}
		return 0;
	}
	
	public function getDirectSignal($x, $y, $z, $side){
		$id = $this->level->getBlockID($x, $y, $z);
		if($id > 0){
			return StaticBlock::getBlock($id)::getDirectSignal($this, $x, $y, $z, $side);
		}
		return 0;
	}
	
	public function hasDirectSignal($x, $y, $z){
		if($this->getDirectSignal($x, $y - 1, $z, 0) || $this->getDirectSignal($x, $y + 1, $z, 1) || $this->getDirectSignal($x, $y, $z - 1, 2) || $this->getDirectSignal($x, $y, $z + 1, 3) || $this->getDirectSignal($x - 1, $y, $z, 4)){
			return true;
		}
		return $this->getDirectSignal($x + 1, $y, $z, 5) ? true : false;
	}
	
	public function hasNeighborSignal($x, $y, $z){
		if($this->getSignal($x, $y - 1, $z, 0) || $this->getSignal($x, $y + 1, $z, 1) || $this->getSignal($x, $y, $z - 1, 2) || $this->getSignal($x, $y, $z + 1, 3) || $this->getSignal($x - 1, $y, $z, 4)){
			return true;
		}
		return $this->getSignal($x + 1, $y, $z, 5) ? true : false;
	}
	
	public function getMaterial($x, $y, $z){
		return StaticBlock::getMaterial($this->level->getBlockID($x, $y, $z));
	}
	
	public function getTopSolidBlock($x, $z){
		$v6 = 127;
		while(true){
			$v8 = $this->getMaterial($x, $v6, $z);
			if(!$v8->blocksMotion || !$v6){
				break;
			}
			--$v6;
		}
		while($v6){
			$v11 = $this->level->getBlockID($x, $v6, $z);
			if($v11){
				$mat = StaticBlock::getMaterial($v11);
				if($mat->blocksMotion && $mat !== Material::$leaves){
					return $v6 + 1;
				}
			}
			--$v6;
		}
		return -1;
	}
	
	public function containsAnyLiquid(AxisAlignedBB $aabb){
		$v5 = (int) floor($aabb->minX);
		$v6 = (int) floor($aabb->maxX + 1.0);
		$v8 = (int) floor($aabb->minY);
		$v9 = (int) floor($aabb->maxY + 1.0);
		$v11 = (int) floor($aabb->minZ);
		$v12 = (int) floor($aabb->maxZ + 1.0);
		for($x = $v5; $x < $v6; ++$x){
			for($y = $v8; $y < $v9; ++$y){
				for($z = $v11; $z < $v12; ++$z){
					if(StaticBlock::getMaterial($this->level->getBlockID($x, $y, $z))->isLiquid){
						return true;
					}
				}
			}
		}
		return false;
	}
	
	public function isUnobstructed(AxisAlignedBB $aabb){
		foreach($this->getEntitiesInAABB($aabb) as $e){
			if(!$e->dead && $e->field_FC){
				return false;
			}
		}
		return true;
	}
	
	public function countInstanceOfBaseType($a2){
		if($a2 < 1 || $a2 > 3){
			return -1;
		}
		$v5 = 0;
		foreach($this->entityList as $e){
			if($e instanceof Entity && $e->getCreatureBaseType() == $a2){
				++$v5;
			}
		}
		return $v5;
	}
	
	public function countInstanceOfType($a2){
		$v5 = 0;
		foreach($this->entityList as $e){
			if($e instanceof Entity && $e->getEntityTypeId() == $a2){
				++$v5;
			}
		}
		return $v5;
	}
	
	public function getNearestPlayer($x, $y, $z, $a5){
		$v5 = -1.0;
		$v11 = null;
		foreach($this->players as $v12){
			if(!($v12->entity instanceof Entity) || $v12->entity->dead){
				continue;
			}
			$dx = $v12->entity->x - $x;
			$dy = $v12->entity->y - $y;
			$dz = $v12->entity->z - $z;
			$v13 = $dx * $dx + $dy * $dy + $dz * $dz;
			if(($a5 < 0.0 || $v13 < ($a5 * $a5)) && ($v5 == -1.0 || $v13 < $v5)){
				$v5 = $v13;
				$v11 = $v12;
			}
		}
		return $v11;
	}
	
	public function getBiomeSource(){
		if($this->biomeSource === null){
			$this->biomeSource = new BiomeSource($this);
		}
		return $this->biomeSource;
	}
	
	public function getMobsAt(MobCategory $a3, $a4, $a5, $a6){
		$v10 = $this->getBiomeSource()->getBiome($a4, $a6);
		if($v10 instanceof Biome){
			return $v10->getMobs($a3);
		}
		return [];
	}
	
	public function getRandomMobSpawnAt(MobCategory $a3, $a4, $a5, $a6){
		$v18 = $this->getMobsAt($a3, $a4, $a5, $a6);
		if(!empty($v18)){
			$v10 = 0;
			foreach($v18 as $v){
				$v10 += $v->rarity;
			}
			$v12 = $this->random->nextInt($v10);
			foreach($v18 as $v){
				$v12 -= $v->rarity;
				if($v12 < 0){
					return new MobSpawnerData($v->rarity, $v->mobtype, $v->min, $v->max);
				}
			}
		}
		return new MobSpawnerData(-128, 0, 0, 0);
	}
	
	public function addEntity(Entity $e){
		$api = $this->server->api->entity;
		if($api->get($e->eid) === false){
			$api->addRaw($e);
		}
		$api->spawnToAll($e);
		return true;
	}
	
	public function getSharedSpawnPos(){
		return $this->getSpawn();
	}
	
	/**
	 * Approximate sky exposure (NostalgiaCore has no skylight layer).
	 */
	public function getSkyLight($x, $y, $z){
		if($y > 127){
			return 15;
		}
		for($yy = 127; $yy > $y; --$yy){
			$id = $this->level->getBlockID($x, $yy, $z);
			if($id > 0 && !StaticBlock::getIsTransparent($id)){
				return 0;
			}
		}
		return 15;
	}
	
	public function getSkyBrightness($x, $y, $z){
		if($y < 0){
			return 0;
		}
		return $this->getSkyLight($x, $y, $z);
	}
	
	public function canSeeSky($x, $y, $z){
		return $this->getSkyLight((int) $x, (int) $y, (int) $z) > 0;
	}
	
	public function getBrightness($x, $y, $z){
		$v2 = $this->getRawBrightness((int) $x, (int) $y, (int) $z);
		if($v2 < 0) $v2 = 0;
		elseif($v2 > 15) $v2 = 15;
		$a = 1.0 - (float) $v2 * 0.0625;
		return ((1.0 - $a) / ($a * 3.0 + 1.0)) * 0.95 + 0.15;
	}
	
	public function getTimeOfDay($a2 = 1.0){
		$time = $this->stopTime ? $this->startTime : $this->getTime();
		$v3 = (((($time % 19200) + $a2) / 19200.0) - 0.25);
		if($v3 < 0.0) $v3 += 1.0;
		if($v3 > 1.0) $v3 -= 1.0;
		$v4 = 1.0 - (cos($v3 * M_PI) + 1.0) * 0.5;
		return $v3 + (($v4 - $v3) / 3.0);
	}
	
	public function getSkyDarken($a2 = 1.0){
		$timeOfDay = $this->getTimeOfDay($a2);
		$v3 = cos(($timeOfDay * 3.1416) + ($timeOfDay * 3.1416));
		$v4 = 1.0 - (($v3 + $v3) + 0.5);
		if($v4 < 0.0){
			$v4 = 0.0;
		}elseif($v4 > 0.8){
			$v4 = 0.8;
		}
		return (int) ($v4 * 11.0);
	}
	
	public function updateSkyBrightness(){
		$sd = $this->getSkyDarken(1.0);
		if($sd == $this->skyDarken){
			return false;
		}
		$this->skyDarken = $sd;
		return true;
	}
	
	public function updateSkyDarken(){
		if(!$this->updateSkyBrightness()){
			return;
		}
	}
	
	/**
	 * @param Entity $a2
	 * @param AxisAlignedBB $bb
	 * @return Entity[]
	 */
	public function getEntities(Entity $a2, AxisAlignedBB $bb){
		$ents = [];
		$minChunkX = (int) floor(($bb->minX - 2) / 16);
		$maxChunkX = (int) floor(($bb->maxX + 2) / 16);
		$minChunkZ = (int) floor(($bb->minZ - 2) / 16);
		$maxChunkZ = (int) floor(($bb->maxZ + 2) / 16);
		for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
			for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
				$ind = "$chunkX $chunkZ";
				foreach($this->entityListPositioned[$ind] ?? [] as $entid){
					$e = $this->entityList[$entid] ?? null;
					if($e instanceof Entity && $e->eid !== $a2->eid
						&& $bb->maxX > $e->boundingBox->minX && $bb->minX < $e->boundingBox->maxX
						&& $bb->maxY > $e->boundingBox->minY && $bb->minY < $e->boundingBox->maxY
						&& $bb->maxZ > $e->boundingBox->minZ && $bb->minZ < $e->boundingBox->maxZ){
						$ents[$entid] = $e;
					}
				}
			}
		}
		return $ents;
	}
	
	public function getEntitiesOfClass($a2, AxisAlignedBB $bb){
		$ents = [];
		$minChunkX = (int) floor(($bb->minX - 2) * 0.0625);
		$maxChunkX = (int) floor(($bb->maxX + 2) * 0.0625);
		$minChunkZ = (int) floor(($bb->minZ - 2) * 0.0625);
		$maxChunkZ = (int) floor(($bb->maxZ + 2) * 0.0625);
		$minChunkY = (int) floor(($bb->minY - 2) / 16);
		$maxChunkY = (int) floor(($bb->maxY + 2) / 16);
		if($minChunkY < 0) $minChunkY = 0; elseif($minChunkY > 7) $minChunkY = 7;
		if($maxChunkY < 0) $maxChunkY = 0; elseif($maxChunkY > 7) $maxChunkY = 7;
		for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
			for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
				$ind = "$chunkX $chunkZ";
				foreach($this->entityListPositioned[$ind] ?? [] as $entid){
					$e = $this->entityList[$entid] ?? null;
					if($e instanceof Entity && $e->getCreatureBaseType() == $a2){
						$cy = (int) floor($e->y / 16);
						if($cy >= $minChunkY && $cy <= $maxChunkY){
							$ents[$entid] = $e;
						}
					}
				}
			}
		}
		return $ents;
	}
	
	public function getEntitiesOfType($type, AxisAlignedBB $bb){
		$ents = [];
		$minChunkX = (int) floor(($bb->minX - 2) * 0.0625);
		$maxChunkX = (int) floor(($bb->maxX + 2) * 0.0625);
		$minChunkZ = (int) floor(($bb->minZ - 2) * 0.0625);
		$maxChunkZ = (int) floor(($bb->maxZ + 2) * 0.0625);
		$minChunkY = (int) floor(($bb->minY - 2) * 0.0625);
		$maxChunkY = (int) floor(($bb->maxY + 2) * 0.0625);
		if($minChunkY < 0) $minChunkY = 0; elseif($minChunkY > 7) $minChunkY = 7;
		if($maxChunkY < 0) $maxChunkY = 0; elseif($maxChunkY > 7) $maxChunkY = 7;
		for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
			for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
				$ind = "$chunkX $chunkZ";
				foreach($this->entityListPositioned[$ind] ?? [] as $entid){
					$e = $this->entityList[$entid] ?? null;
					if($e instanceof Entity && $e->getEntityTypeId() == $type){
						$cy = (int) floor($e->y / 16);
						if($cy >= $minChunkY && $cy <= $maxChunkY){
							$ents[$entid] = $e;
						}
					}
				}
			}
		}
		return $ents;
	}
	
	public function handleMaterialAcceleration(AxisAlignedBB $aabb, Material $material, Entity $entity){
		$minX = floor($aabb->minX);
		$maxX = ceil($aabb->maxX);
		$minY = floor($aabb->minY);
		$maxY = ceil($aabb->maxY);
		$minZ = floor($aabb->minZ);
		$maxZ = ceil($aabb->maxZ);
		
		//1.5.2 checks that all chunks exist, not needed here i think
		
		$appliedVelocity = false;
		$velocityVec = new Vector3(0, 0, 0);
		for($x = $minX; $x < $maxX; ++$x){
			for($y = $minY; $y < $maxY; ++$y){
				for($z = $minZ; $z < $maxZ; ++$z){
					[$block, $meta] = $this->level->getBlock($x, $y, $z);
					$mat = StaticBlock::getMaterial($block);
					if($material == $mat){
						$v16 = ($y + 1) - LiquidBlock::getPercentAir($meta);
						if($maxY >= $v16){
							$appliedVelocity = true;
							StaticBlock::$prealloc[$block]::addVelocityToEntity($this, $x, $y, $z, $entity, $velocityVec);
						}
						
					}
				}
			}
		}
		
		if($velocityVec->length() > 0){ //also checks is player flying
			$velocityVec = $velocityVec->normalize(); //TODO do not use vec methods
			$v18 = 0.014;
			$entity->speedX += $velocityVec->x * $v18;
			$entity->speedY += $velocityVec->y * $v18;
			$entity->speedZ += $velocityVec->z * $v18;
		}
		
		return $appliedVelocity;
	}
	/**
	 * @param Entity $e
	 * @param AxisAlignedBB $aABB
	 * @return AxisAlignedBB[]
	 */
	public function getCubes(Entity $e, AxisAlignedBB $aABB) {
		$aABBs = [];
		$x0 = floor($aABB->minX);
		$x1 = floor($aABB->maxX + 1);
		$y0 = floor($aABB->minY);
		$y1 = floor($aABB->maxY + 1);
		$z0 = floor($aABB->minZ);
		$z1 = floor($aABB->maxZ + 1);
		
		for($x = $x0; $x < $x1; ++$x) {
			for($z = $z0; $z < $z1; ++$z) {
				for($y = $y0 - 1; $y < $y1; ++$y) {
					$bid = $this->level->getBlockID($x, $y, $z);
					if($bid > 0){
						$blockBounds = StaticBlock::$prealloc[$bid]::getCollisionBoundingBoxes($this, $x, $y, $z, $e); //StaticBlock::getBoundingBoxForBlockCoords($b, $x, $y, $z);
						
						foreach($blockBounds as $blockBound){
							if($aABB->intersectsWith_($blockBound)) $aABBs[] = $blockBound;
						}
					}
				}
			}
		}
		
		return $aABBs;
	}
	
	public function __destruct(){
		$this->close();
	}
	
	public function isDay(){
		return $this->getTime() % 19200 < TimeAPI::$phases["sunset"];
	}
	public function setNightMode($v){
		$this->nightMode = $v ? 1 : 0;
	}
	public function isNightMode(){
		return $this->nightMode;
	}
	public function isNight(){
		$t = $this->getTime() % 19200;
		return $t < TimeAPI::$phases["sunrise"] && $t > TimeAPI::$phases["sunset"];
	}
	public function save($force = false, $entities = true, $tiles = true, $blockupdates = true){
		if(!isset($this->level)){
			return false;
		}
		if($this->server->saveEnabled === false and $force === false){
			return;
		}

		if($entities){
			$entities = [];
			
			foreach($this->entityList as $entity){
				if($entity instanceof Entity){
					$entities[] = $entity->createSaveData();
				}
			}
			$this->entities->setAll($entities);
			$this->entities->save();
		}
		if($tiles){
			$tiles = [];
			foreach($this->server->api->tile->getAll($this) as $tile){
				$tiles[] = $tile->data;
			}
			$this->tiles->setAll($tiles);
			$this->tiles->save();
		}
		if($blockupdates){
			$blockUpdates = [];
			$updates = $this->server->query("SELECT x,y,z,type,delay FROM blockUpdates WHERE level = '" . $this->getName() . "';");
			if($updates !== false and $updates !== true){
				$timeu = microtime(true);
				while(($row = $updates->fetchArray(SQLITE3_NUM)) !== false){
					// Reuse the same keys for every entry, including large pre-existing queues.
					$blockUpdates[] = ["x" => $row[0], "y" => $row[1], "z" => $row[2],
						"type" => $row[3], "delay" => max(1, ($row[4] - $timeu) * 20)];
				}
			}

			$this->blockUpdates->setAll($blockUpdates);
			$this->blockUpdates->save();
			// SQLite holds the live queue; the YAML snapshot is only needed during save.
			$this->blockUpdates->setAll([]);
		}

		$this->level->setData("time", (int) $this->time);
		$this->level->doSaveRound();
		$this->level->saveData();
		$this->nextSave = microtime(true) + 45;
	}

	public function getName(){
		return $this->name;//return $this->level->getData("name");
	}

	public function useChunk($X, $Z, Player $player){
		if(!isset($this->usedChunks[$X . "." . $Z])){
			$this->usedChunks[$X . "." . $Z] = [];
		}
		$this->usedChunks[$X . "." . $Z][$player->CID] = true;
		if(isset($this->level)){
			$this->level->loadChunk($X, $Z);
		}
	}

	public function freeAllChunks(Player $player){
		foreach($this->usedChunks as $i => $c){
			unset($this->usedChunks[$i][$player->CID]);
		}
	}

	public function freeChunk($X, $Z, Player $player){
		unset($this->usedChunks[$X . "." . $Z][$player->CID]);
	}
	
	public function checkCollisionsFor(Entity $e){
		if($e->level->getName() != $this->getName()){
			return false; //not the same world
		}
		foreach($this->entityList as $e1){
			if($e->boundingBox->intersectsWith($e1->boundingBox) && $e1->isCollidable){
				$e->onCollideWith($e1);
				$e1->onCollideWith($e);
			}
		}
	}
	public function isObstructed($e){
		
	}
	
	public function checkSleep(){ //TODO events?
		if(count($this->players) == 0) return false;
		if($this->server->api->time->getPhase($this)  === "night"){ //TODO vanilla
			foreach($this->players as $p){
				if(!$p->isSleeping || $p->sleepingTime < 100){
					return false;
				}
			}
			$this->server->api->time->set("day", $this);
		}
		foreach($this->players as $p){
			if($p->isSleeping) $p->stopSleep();
		}
	}
	
	public function checkThings(){
		if(!isset($this->level)){
			return false;
		}
		$now = microtime(true);
		$this->players = $this->server->api->player->getAll($this);
		
		if(count($this->changedCount) > 0){
			arsort($this->changedCount);
			$reorder = false;
			foreach($this->changedCount as $index => $count){
				if($count < 582){//Optimal value, calculated using the relation between minichunks and single packets
					break;
				}
				foreach($this->players as $p){
					unset($p->chunksLoaded[$index]);
				}
				$reorder = true;
				unset($this->changedBlocks[$index]);
			}
			$this->changedCount = [];
			
			if($reorder){
				foreach($this->players as $p){
					$p->orderChunks();
				}
			}
			
			if(count($this->changedBlocks) > 0){
				foreach($this->changedBlocks as $i => $blocks){
					foreach($blocks as $b){
						$x = ($b >> 32) & 0xff;
						$y = ($b >> 24) & 0xff;
						$z = ($b >> 16) & 0xff;
						$id =($b >> 8) & 0xff;
						$meta = $b & 0xff;
						foreach($this->players as $p){
							$p->addBlockUpdateIntoQueue($x, $y, $z, $id, $meta);
						}
					}
					unset($this->changedBlocks[$i]);
				}
				$this->changedBlocks = [];
			}
		}
		
		if($this->nextSave < $now){
			$this->save(false, true, true, true);
		}
	}

	public function isSpawnChunk($X, $Z){
		$spawnX = $this->level->getData("spawnX") >> 4;
		$spawnZ = $this->level->getData("spawnZ") >> 4;
		return abs($X - $spawnX) <= 1 and abs($Z - $spawnZ) <= 1;
	}

	public function getBlockRaw(Vector3 $pos){
		$b = $this->level->getBlock($pos->x, $pos->y, $pos->z);
		return BlockAPI::get($b[0], $b[1], new Position($pos->x, $pos->y, $pos->z, $this));
	}

	public function setBlockRaw(Vector3 $pos, Block $block, $direct = true, $send = true){
		if(($ret = $this->level->setBlock($pos->x, $pos->y, $pos->z, $block->getID(), $block->getMetadata())) === true and $send !== false){
			if($direct === true){
				$this->addBlockToSendQueue($pos->x, $pos->y, $pos->z, $block->id, $block->meta);
			}elseif($direct === false){
				if(!($pos instanceof Position)){
					$pos = new Position($pos->x, $pos->y, $pos->z, $this);
				}
				$block->position($pos);
				$i = ($pos->x >> 4) . ":" . ($pos->y >> 4) . ":" . ($pos->z >> 4);
				if(!isset($this->changedBlocks[$i])){
					$this->changedBlocks[$i] = [];
					$this->changedCount[$i] = 0;
				}
				$this->changedBlocks[$i][] = ($block->x & 0xff) << 32 | ($block->y & 0xff) << 24 | ($block->z & 0xff) << 16 | ($block->getID() & 0xff) << 8 | ($block->meta & 0xff);
				++$this->changedCount[$i];
			}
		}
		return $ret;
	}
	public function fastSetBlockUpdateMeta($x, $y, $z, $meta, $updateBlock = false){
		$this->level->setBlockDamage($x, $y, $z, $meta);
		$id = $this->level->getBlockID($x, $y, $z);
		$this->addBlockToSendQueue($x, $y, $z, $id, $meta);
		if($updateBlock){
			$this->updateNeighborsAt($x, $y, $z, $id);
		}
	}
	
	public function updateNeighborsAt($x, $y, $z, $oldID){
		$block = $this->level->getBlockID($x - 1, $y, $z);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x - 1, $y, $z, $x, $y, $z, $oldID);
		$block = $this->level->getBlockID($x + 1, $y, $z);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x + 1, $y, $z, $x, $y, $z, $oldID);
		
		$block = $this->level->getBlockID($x, $y - 1, $z);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x, $y - 1, $z, $x, $y, $z, $oldID);
		$block = $this->level->getBlockID($x, $y + 1, $z);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x, $y + 1, $z, $x, $y, $z, $oldID);
		
		$block = $this->level->getBlockID($x, $y, $z - 1);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x, $y, $z - 1, $x, $y, $z, $oldID);
		$block = $this->level->getBlockID($x, $y, $z + 1);
		if($block) StaticBlock::getBlock($block)::neighborChanged($this, $x, $y, $z + 1, $x, $y, $z, $oldID);
	}
	
	public function fastSetBlockUpdate($x, $y, $z, $id, $meta, $updateBlocksAround = false, $tiles = false){
		$oldID = $this->level->getBlockID($x, $y, $z);
		
		$this->level->setBlock($x, $y, $z, $id, $meta);
		
		if($tiles){ //TODO rewrite
			$this->server->api->tile->invalidateAll($this, $x, $y, $z);
		}
		if($updateBlocksAround){
			self::updateNeighborsAt($x, $y, $z, $oldID);
		}
		$this->addBlockToSendQueue($x, $y, $z, $id, $meta);
	}
	/**
	 * Contains light updates. Light update is an integer that contains min/max block coords and light layer
	 * Format: 0011ffeeddccbbaa
	 * 00 - unused(8th byte)
	 * 11 - light layer(currently must be 0(block), future: 15(sky))
	 * ff, ee, dd - minX, minY, minZ
	 * cc, bb, aa - maxX, maxY, maxZ
	 * @var int[]
	 */
	public $lightUpdates = [];
	public $lightUpdateIndx = -1;
	public function handleBlockLightUpdate($minX, $minY, $minZ, $maxX, $maxY, $maxZ){
		if(!PocketMinecraftServer::$ENABLE_LIGHT_UPDATES) return;
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($y = $minY; $y <= $maxY; ++$y){
					$brightness = $this->level->getBlockLight($x, $y, $z);
					$blockID = $this->level->getBlockID($x, $y, $z);
					$lightBlock = StaticBlock::$lightBlock[$blockID];
					if($lightBlock == 0) $lightBlock = 1;
					$lightEmission = StaticBlock::$lightEmission[$blockID];
					$newBrightness = 0;
					if($lightBlock <= 14 || $lightEmission != 0){
						$xNegBright = $this->level->getBlockLight($x-1, $y, $z);
						$xPosBright = $this->level->getBlockLight($x+1, $y, $z);
						$yNegBright = $this->level->getBlockLight($x, $y-1, $z);
						$yPosBright = $this->level->getBlockLight($x, $y+1, $z);
						$zNegBright = $this->level->getBlockLight($x, $y, $z-1);
						$zPosBright = $this->level->getBlockLight($x, $y, $z+1);
						
						$v15 = $xNegBright;
						if($xPosBright > $v15) $v15 = $xPosBright;
						if($yNegBright > $v15) $v15 = $yNegBright;
						if($yPosBright > $v15) $v15 = $yPosBright;
						if($zNegBright > $v15) $v15 = $zNegBright;
						if($zPosBright > $v15) $v15 = $zPosBright;
						
						$newBrightness = $v15 - $lightBlock;
						if($newBrightness < 0) $newBrightness = 0;
						if($lightEmission > $newBrightness) $newBrightness = $lightEmission;
					}
					
					if($brightness != $newBrightness){
						$this->level->setBlockLight($x, $y, $z, $newBrightness);
						$v4 = $newBrightness - 1;
						if($v4 < 0) $v4 = 0;
						$this->updateLightIfOtherThan(0, $x-1, $y, $z, $v4);
						$this->updateLightIfOtherThan(0, $x, $y-1, $z, $v4);
						$this->updateLightIfOtherThan(0, $x, $y, $z-1, $v4);
						if($x+1 >= $maxX) $this->updateLightIfOtherThan(0, $x+1, $y, $z, $v4);
						if($y+1 >= $maxY) $this->updateLightIfOtherThan(0, $x, $y+1, $z, $v4);
						if($z+1 >= $maxZ) $this->updateLightIfOtherThan(0, $x, $y, $z+1, $v4);
					}
				}
			}
		}
	}
	
	/**
	 * Gets block brightness based on skylight, blocklight and subtracts skyDarken.
	 * @param int $x
	 * @param int $y
	 * @param int $z
	 */
	public function getSeenPercent(Vector3 $a2, AxisAlignedBB $a3){
		//Ported from Level::getSeenPercent (MCPE 0.8.1)
		$v3 = 0;
		$v7 = 0.0;
		$v8 = 0;
		$v9 = $a3->maxY - $a3->minY;
		$v10 = ($v9 + $v9) + 1.0;
		$v11 = ($a3->maxZ - $a3->minZ) + ($a3->maxZ - $a3->minZ);
		$v12 = 1.0 / (($a3->maxX - $a3->minX) + ($a3->maxX - $a3->minX) + 1.0);
		$v13 = 1.0 / $v10;
		do{
			$v15 = 0.0;
			do{
				$v14 = 0.0;
				do{
					++$v3;
					$start = new Vector3($a3->minX + ($a3->maxX - $a3->minX) * $v7, $a3->minY + ($a3->maxY - $a3->minY) * $v15, $a3->minZ + ($a3->maxZ - $a3->minZ) * $v14);
					$a1 = $this->rayTraceBlocks($start, $a2);
					$v14 += 1.0 / ($v11 + 1.0);
					if($a1 === null){
						++$v8;
					}
				}while($v14 <= 1.0);
				$v15 += $v13;
			}while($v15 <= 1.0);
			$v7 += $v12;
		}while($v7 <= 1.0);
		return $v8 / $v3;
	}
	
	public function getRawBrightness($x, $y, $z, $recursive = true){
		if($recursive){
			$v9 = $this->level->getBlockID($x, $y, $z);
			if($v9 == SLAB || $v9 == FARMLAND || $v9 == WOOD_SLAB){
				$rawbright = $this->getRawBrightness($x, $y + 1, $z, false);
				$v15 = $this->getRawBrightness($x + 1, $y, $z, false);
				$v11 = $this->getRawBrightness($x - 1, $y, $z, false);
				$v12 = $this->getRawBrightness($x, $y, $z + 1, false);
				$result = $this->getRawBrightness($x, $y, $z - 1, false);
				if($v15 >= $rawbright) $rawbright = $v15;
				if($rawbright >= $v11) $v11 = $rawbright;
				if($v11 >= $v12) $v12 = $v11;
				if($v12 >= $result) return $v12;
				return $result;
			}
		}
		if($y < 0){
			return 0;
		}
		if($y > 127){
			return max(0, 15 - $this->skyDarken);
		}
		$v10 = $this->getSkyLight((int) $x, (int) $y, (int) $z) - $this->skyDarken;
		$res = $this->level->getBlockLight((int) $x, (int) $y, (int) $z);
		if($res < $v10) return $v10;
		return $res;
	}
	
	/**
	 * Schedules light update. Make sure to check that coordinates are in range.
	 * @param int $layer - light layer(0 - block, 15 - sky(not implemented as of now)). 
	 * @param int $minX - must be in range (0, 255). Must be less than maxX.
	 * @param int $minY - must be in range (0, 127). Must be less than maxY.
	 * @param int $minZ - must be in range (0, 255). Must be less than maxZ.
	 * @param int $maxX - must be in range (0, 255). Must be more than minX.
	 * @param int $maxY - must be in range (0, 127). Must be more than minY.
	 * @param int $maxZ - must be in range (0, 255). Must be more than minZ.
	 */
	public function updateLight($layer, $minX, $minY, $minZ, $maxX, $maxY, $maxZ){
		if(!PocketMinecraftServer::$ENABLE_LIGHT_UPDATES) return;
		/*$max = 5; //no idea is it needed for block light
		$sz = $this->lightUpdateIndx;
		if($sz < $max) $max = $sz;
		for($i = 0; $i < $max; ++$i){
			$upd = $this->lightUpdates[$i];
			$llayer = $upd >> 48;
			
			if($layer == $llayer){
				$maZ = $upd & 0xff;
				$maY = ($upd >> 8) & 0xff;
				$maX = ($upd >> 16) & 0xff;
				$miZ = ($upd >> 24) & 0xff;
				$miY = ($upd >> 32) & 0xff;
				$miX = ($upd >> 40) & 0xff;
				if($miX <= $minX && $miY <= $minY && $miZ <= $minZ && $maX >= $maxX && $maY >= $maxY && $maZ >= $maxZ){
					//console("light happen is scheduled to happen already");
					return;
				}
				if($miX-1 > $minX || $miY-1 > $minY || $miZ-1 > $minZ || $maX+1 < $maxX || $maY+1 < $maxY || $maZ+1 < $maxZ){
					continue;
				}
				if($miX < $minX) $minX = $miX;
				if($miY < $minY) $minY = $miY;
				if($miZ < $minZ) $minZ = $miZ;
				if($maX > $maxX) $maxX = $maX;
				if($maY > $maxY) $maxY = $maY;
				if($maZ > $maxZ) $maxZ = $maZ;
				
				if((($maxZ-$minZ)*($maX-$minY)*($maxX-$minX) - ($maX-$miX)*($maZ-$miZ)*($maY-$miY)) > 2){
					continue;
				}
				
				$indx = $i;
				goto update_light_in_array;
			}
		}*/
		$indx = ++$this->lightUpdateIndx;
		/*if($maxX < $minX){
			$s = $minX;
			$minX = $maxX;
			$maxX = $s;
		}
		if($maxY < $minY){
			$s = $minY;
			$minY = $maxY;
			$maxY = $s;
		}
		if($maxZ < $minZ){
			$s = $minZ;
			$minZ = $maxZ;
			$maxZ = $s;
		}
		
		update_light_in_array:
		if($minX < 0) $minX = 0;
		if($minX > 255) $minX = 255;
		if($minY < 0) $minY = 0;
		if($minY > 127) $minY = 127;
		if($minZ < 0) $minZ = 0;
		if($minZ > 255) $minZ = 255;
		
		if($maxX < 0) $minX = 0;
		if($maxX > 255) $minX = 255;
		if($maxY < 0) $minY = 0;
		if($maxY > 127) $minY = 127;
		if($maxZ < 0) $maxZ = 0;
		if($maxZ > 255) $maxZ = 255;*/
		
		$update = ($layer << 48) | ($minX << 40) | ($minY << 32) | ($minZ << 24) | ($maxX << 16) | ($maxY << 8) | ($maxZ);
		$this->lightUpdates[$indx] = $update;
	}
	
	public function updateLightIfOtherThan($layer, $x, $y, $z, $level){
		if($y < 0 || $y > 127 || $x < 0 || $x > 255 || $z < 0 || $z > 255) return;
		if($layer == 0){
			$blockID = $this->level->getBlockID($x, $y, $z);
			$emission = StaticBlock::$lightEmission[$blockID];
			if($emission > $level) $level = $emission;
			
			if($this->level->getBlockLight($x, $y, $z) != $level){
				$this->updateLight($layer, $x, $y, $z, $x, $y, $z);
			}
		}
	}
	public function updateLights(){
		if($this->lightUpdateIndx < 0) return false;
		$limit = 500;
		do{
			$upd = $this->lightUpdates[$this->lightUpdateIndx];
			unset($this->lightUpdates[$this->lightUpdateIndx]);
			--$this->lightUpdateIndx;
			$maxZ = $upd & 0xff;
			$maxY = ($upd >> 8) & 0xff;
			$maxX = ($upd >> 16) & 0xff;
			$minZ = ($upd >> 24) & 0xff;
			$minY = ($upd >> 32) & 0xff;
			$minX = ($upd >> 40) & 0xff;	
			$layer = $upd >> 48;
			if($layer == 0) $this->handleBlockLightUpdate($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			else console("wha");
			if(!--$limit) return true;
		}while($this->lightUpdateIndx >= 0);
		if(count($this->lightUpdates) > 0) return true;
		$this->lightUpdates = []; //php uses a lot of memory without this thing if it performed a lot of light updates
		return false;
	}
	public function onTick(PocketMinecraftServer $server, $currentTime){
		$this->level->forceLightUpdatesIfNeeded();
		$this->updateSkyBrightness();
		
		$this->spawnMonsters = MobSpawner::$spawnMobs ? 1 : 0;
		$this->spawnAnimals = MobSpawner::$spawnAnimals ? 1 : 0;
		if($this->spawnMonsters || $this->spawnAnimals){
			if(self::$_D6E4DF90 + 1 > 1){
				self::$_D6E4DF90 = 0;
				$spawnMonsters = $this->spawnMonsters;
				if($spawnMonsters) $spawnMonsters = $server->difficulty > 0;
				$spawnAnimals = $this->spawnAnimals;
				if($spawnAnimals) $spawnAnimals = ($this->getTime() % 400) <= 1;
				MobSpawner::tick($this, $spawnMonsters, $spawnAnimals);
			}else{
				++self::$_D6E4DF90;
			}
		}
		
		if(!$this->stopTime) ++$this->time;
		for($cX = 0; $cX < 16; ++$cX){
			for($cZ = 0; $cZ < 16; ++$cZ){
				$index = $this->level->getIndex($cX, $cZ);
				if(!isset($this->level->chunks[$index]) || $this->level->chunks[$index] === false) continue;
				$ch = &$this->level->chunks[$index];
				for($c = 0; $c <= 20; ++$c){
					$xyz = mt_rand(0, 0xffffffff) >> 2;
					$x = $xyz & 0xf;
					$z = ($xyz >> 8) & 0xf;
					$y = ($xyz >> 16) & 0x7f;
					$cy = $ch[$y >> 4];
					if($cy === false) continue;
					$id = ord($cy[($y & 0xf) + ($x << 5) + ($z << 9)]);
					if(isset(self::$randomUpdateBlocks[$id])){
						$cl = StaticBlock::$prealloc[$id];
						$cl::onRandomTick($this, ($cX << 4) + $x, $y, $z + ($cZ << 4));
					}
				}
			}
		}

		$this->totalMobsAmount = 0;
		$post = [];
		
		foreach($this->entityList as $k => $e){
			if(!($e instanceof Entity)){
				unset($this->entityList[$k]);
				unset($this->server->entities[$k]);
				//TODO try to remove from $entityListPositioned?
				continue;
			}
			
			$dd = CORRECT_ENTITY_CLASSES[$e->class] ?? false;
			if($dd === false || ($dd !== true && !isset($dd[$e->type]))){
				ConsoleAPI::warn("Entity $k has invalid entity! {$e->class} {$e->type}");
				$e->close();
				
				unset($this->entityList[$k]);
				unset($this->server->entities[$k]);
				
				$curChunkX = (int)$e->x >> 4;
				$curChunkZ = (int)$e->z >> 4;
				$index = "$curChunkX $curChunkZ";
				
				if(isset($this->entityListPositioned[$index][$k])){
					unset($this->entityListPositioned[$index][$k]);
				}
				
				continue;
			}
			$curChunkX = (int)$e->x >> 4;
			$curChunkZ = (int)$e->z >> 4;
			if($e->class === ENTITY_MOB && !$e->isPlayer()){
				++$this->totalMobsAmount;
			}
			
			$e->update($currentTime);
			if(!$e->isPlayer()) $post[] = $k;
			
			if($e instanceof Entity){
				$newChunkX = (int)$e->x >> 4;
				$newChunkZ = (int)$e->z >> 4;
				if($e->chunkX != $newChunkX || $e->chunkZ != $newChunkZ){
					$oldIndex = "{$e->chunkX} {$e->chunkZ}";
					unset($this->entityListPositioned[$oldIndex][$e->eid]);
					
					if($e->level == $this){
						$e->chunkX = $newChunkX;
						$e->chunkZ = $newChunkZ;
						$newIndex = "$newChunkX $newChunkZ";
						$this->entityListPositioned[$newIndex][$e->eid] = $e->eid;
					}
				}
				if($e->level != $this && isset($this->entityListPositioned["$curChunkX $curChunkZ"])){
					unset($this->entityListPositioned["$curChunkX $curChunkZ"][$e->eid]);
				}elseif($curChunkX != $newChunkX || $curChunkZ != $newChunkZ){
					$index = "$curChunkX $curChunkZ"; //while creating index like $curChunkX << 32 | $curChunkZ is faster, placing it inside list is slow
					$newIndex = "$newChunkX $newChunkZ";
					unset($this->entityListPositioned[$index][$e->eid]);
					$this->entityListPositioned[$newIndex][$e->eid] = $e->eid; //set to e->eid to avoid possible memory leaks
				}
				
				if($e->searchForClosestPlayers){
					$e->handlePrePlayerSearcher();
					
					foreach($this->players as $player){
						$dist = ($e->x - $player->entity->x)*($e->x - $player->entity->x) + ($e->y - $player->entity->y)*($e->y - $player->entity->y) + ($e->z - $player->entity->z)*($e->z - $player->entity->z);
						$e->handlePlayerSearcher($player, $dist);
					}
				}
				
				
				
			}elseif(isset($this->entityListPositioned["$curChunkX $curChunkZ"])){
				unset($this->entityListPositioned["$curChunkX $curChunkZ"][$k]);
			}
		}
		
		$this->checkSleep();
		
		foreach($this->players as $player){
			if(!$player->spawned) continue;
			foreach($post as $eid){
				$e = $this->entityList[$eid] ?? false;
				if(!($e instanceof Entity)){
					continue;
				}
				$player->addEntityMovementUpdateToQueue($e);
			}
			$player->sendEntityMovementUpdateQueue();
			
			foreach($this->queuedBlockUpdates as $ind => $update){
				$x = $update[0];
				$y = $update[1];
				$z = $update[2];
				$idmeta = $this->level->getBlock($x, $y, $z);
				$id = $idmeta[0];
				$meta = $idmeta[1];
				$player->addBlockUpdateIntoQueue($x, $y, $z, $id, $meta);
			}
			$player->sendBlockUpdateQueue();
		}
		
		$this->queuedBlockUpdates = [];
		$this->updateLights();
	}
	
	public function isBoundingBoxOnFire(AxisAlignedBB $bb){
		return $this->containsFireTile($bb);
	}
	
	public function containsFireTile(AxisAlignedBB $bb){
		$minX = floor($bb->minX);
		$maxX = floor($bb->maxX + 1);
		$minY = floor($bb->minY);
		$maxY = floor($bb->maxY + 1);
		$minZ = floor($bb->minZ);
		$maxZ = floor($bb->maxZ + 1);
		
		for($x = $minX; $x < $maxX; ++$x){
			for($y = $minY; $y < $maxY; ++$y){
				for($z = $minZ; $z < $maxZ; ++$z){
					$blockAt = $this->level->getBlockID($x, $y, $z);
					if($blockAt == FIRE || $blockAt == STILL_LAVA || $blockAt == LAVA) return true;
				}
			}
		}
		
		return false;
	}
	public function getEntitiesInAABBOfType(AxisAlignedBB $bb, $class){
		$minChunkX = ((int)($bb->minX)) >> 4;
		$minChunkZ = ((int)($bb->minZ)) >> 4;
		$maxChunkX = ((int)($bb->maxX)) >> 4;
		$maxChunkZ = ((int)($bb->maxZ)) >> 4;
		$ents = [];
		for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
			for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
				$ind = "$chunkX $chunkZ";
				foreach($this->entityListPositioned[$ind] ?? [] as $ind2 => $entid){
					if(isset($this->entityList[$entid]) && $this->entityList[$entid] instanceof Entity && $this->entityList[$entid]->class === $class && $this->entityList[$entid]->boundingBox->intersectsWith($bb)){
						$ents[$entid] = $this->entityList[$entid];
					}elseif(!isset($this->entityList[$entid])){
						ConsoleAPI::debug("Removing entity from level array at index $ind/$ind2: $entid");
						unset($this->entityListPositioned[$ind][$ind2]);
					}
				}
			}
		}
		return $ents;
	}
	/**
	 * @param AxisAlignedBB $bb
	 * @return Entity[]
	 */
	public function getEntitiesInAABB(AxisAlignedBB $bb){
		$minChunkX = ((int)($bb->minX)) >> 4;
		$minChunkZ = ((int)($bb->minZ)) >> 4;
		$maxChunkX = ((int)($bb->maxX)) >> 4;
		$maxChunkZ = ((int)($bb->maxZ)) >> 4;
		$ents = [];
		//TODO also index by chunkY?
		for($chunkX = $minChunkX; $chunkX <= $maxChunkX; ++$chunkX){
			for($chunkZ = $minChunkZ; $chunkZ <= $maxChunkZ; ++$chunkZ){
				$ind = "$chunkX $chunkZ";
				foreach($this->entityListPositioned[$ind] ?? [] as $ind2 => $entid){
					if(isset($this->entityList[$entid]) && $this->entityList[$entid] instanceof Entity && $this->entityList[$entid]->boundingBox->intersectsWith($bb)){
						$ents[$entid] = $this->entityList[$entid];
					}elseif(!isset($this->entityList[$entid])){
						ConsoleAPI::debug("Removing entity from level array at index $ind/$ind2: $entid");
						unset($this->entityListPositioned[$ind][$ind2]);
					}
				}
			}
		}
		return $ents;
	}
	
	public function addBlockToSendQueue($x, $y, $z, $id, $meta){
		if(!$this->forceDisableBlockQueue){
			$this->queuedBlockUpdates["$x $y $z"] = [$x, $y, $z, $id, $meta];
		}
	}
	
	public function setBlock(Vector3 $pos, Block $block, $update = true, $tiles = false, $direct = false){
		if(!isset($this->level) or (($pos instanceof Position) and $pos->level !== $this) or $pos->x < 0 or $pos->y < 0 or $pos->z < 0){
			return false;
		}
		$oldID = $this->level->getBlockID($pos->x, $pos->y, $pos->z);
		$ret = $this->level->setBlock($pos->x, $pos->y, $pos->z, $block->getID(), $block->getMetadata());
		if($ret === true){ 
			if(!($pos instanceof Position)){
				$pos = new Position($pos->x, $pos->y, $pos->z, $this);
			}
			$block->position($pos);
			if($direct === true){
				$this->addBlockToSendQueue($pos->x, $pos->y, $pos->z, $block->id, $block->meta);
			}else{
				$i = ($pos->x >> 4) . ":" . ($pos->y >> 4) . ":" . ($pos->z >> 4);
				if(!isset($this->changedBlocks[$i])){
					$this->changedBlocks[$i] = [];
					$this->changedCount[$i] = 0;
				}
				$this->changedBlocks[$i][] = ($block->x & 0xff) << 32 | ($block->y & 0xff) << 24 | ($block->z & 0xff) << 16 | ($block->getID() & 0xff) << 8 | ($block->meta & 0xff);
				++$this->changedCount[$i];
			}
			
			if($tiles === true){
				$this->server->api->tile->invalidateAll($this, $pos->x, $pos->y, $pos->z);
			}
			
			if($update === true){
				$this->updateNeighborsAt($pos->x, $pos->y, $pos->z, $oldID);
			}
			
		}
		return $ret;
	}

	public function getMiniChunk($X, $Z, $Y){
		if(!isset($this->level)){
			return false;
		}
		return $this->level->getMiniChunk($X, $Z, $Y);
	}

	public function setMiniChunk($X, $Z, $Y, $data){
		if(!isset($this->level)){
			return false;
		}
		$this->changedCount[$X . ":" . $Y . ":" . $Z] = 4096;
		return $this->level->setMiniChunk($X, $Z, $Y, $data);
	}

	public function loadChunk($X, $Z){
		if(!isset($this->level)){
			return false;
		}
		return $this->level->loadChunk($X, $Z);
	}

	public function unloadChunk($X, $Z, $force = false){
		if(!isset($this->level)){
			return false;
		}

		if($force !== true and $this->isSpawnChunk($X, $Z)){
			return false;
		}
		return $this->level->unloadChunk($X, $Z, $this->server->saveEnabled);
	}

	public function getOrderedChunk($X, $Z, $Yndex){
		if(!isset($this->level)){
			return false;
		}

		$raw = [];
		for($Y = 0; $Y < 8; ++$Y){
			if(($Yndex & (1 << $Y)) > 0){
				$raw[$Y] = $this->level->getMiniChunk($X, $Z, $Y);
			}
		}

		$ordered = "";
		$flag = chr($Yndex);
		for($j = 0; $j < 256; ++$j){
			$ordered .= $flag;
			foreach($raw as $mini){
				$ordered .= substr($mini, $j << 5, 24); //16 + 8
			}
		}
		return $ordered;
	}

	public function getOrderedMiniChunk($X, $Z, $Y){
		if(!isset($this->level)){
			return false;
		}
		$raw = $this->level->getMiniChunk($X, $Z, $Y);
		$ordered = "";
		$flag = chr(1 << $Y);
		for($j = 0; $j < 256; ++$j){
			$ordered .= $flag . substr($raw, $j << 5, 24); //16 + 8
		}
		return $ordered;
	}

	public function getSafeSpawn($spawn = false){
		if($spawn === false){
			$spawn = $this->getSpawn();
		}
		if($spawn instanceof Vector3){
			$x = (int) round($spawn->x);
			$fy = $y = (int) round($spawn->y);
			$z = (int) round($spawn->z);
			if($x < 0 || $x > 255 || $z < 0 || $z > 255){
				return new Position($x, 128, $z, $this);
			}
			for(; $y > 0; --$y){
				$v = new Vector3($x, $y, $z);
				$b = $this->getBlock($v->getSide(0));
				if($b === false){
					return $spawn;
				}elseif(!($b instanceof AirBlock)){
					break;
				}
			}
			if($y == 0){
				return new Position($x, $fy, $z, $this); //force tp to default if pos is empty
			}
			for(; $y < 128; ++$y){
				$v = new Vector3($x, $y, $z);
				if($this->getBlock($v->getSide(1)) instanceof AirBlock){
					if($this->getBlock($v) instanceof AirBlock){
						return new Position($x, $y, $z, $this);
					}
				}else{
					++$y;
				}
			}
			return new Position($x, $y, $z, $this);
		}
		return false;
	}

	public function getSpawn(){
		if(!isset($this->level)){
			return false;
		}
		return new Position($this->level->getData("spawnX"), $this->level->getData("spawnY"), $this->level->getData("spawnZ"), $this);
	}
	
	/**
	 * @param number $x
	 * @param number $y
	 * @param number $z
	 * @param boolean $positionfy assign coordinates to block or not
	 * @return GenericBlock | false if failed
	 */
	
	/**
	 * vanilla LevelSource::getTile - block id at position
	 */
	public function getTile($x, $y, $z){
		$b = $this->level->getBlock((int)$x, (int)$y, (int)$z);
		return $b[0];
	}

	/**
	 * vanilla Level::findPath(Entity*, Entity*, float, bool, bool, bool, bool)
	 * flags: canPassDoors, canOpenDoors, avoidWater, canFloat
	 */
	public function findPath(Entity $e, Entity $to, $radius, $a5 = true, $a6 = false, $a7 = false, $a8 = true){
		$finder = new PathFinder($this, $a5, $a6, $a7, $a8);
		return $finder->findPathEntity($e, $to, $radius);
	}

	/**
	 * vanilla Level::findPath(Entity*, int, int, int, float, bool, bool, bool, bool)
	 */
	public function findPathXYZ(Entity $e, $x, $y, $z, $rad, $a7 = true, $a8 = false, $a9 = false, $a10 = true){
		$finder = new PathFinder($this, $a7, $a8, $a9, $a10);
		return $finder->findPathXYZ($e, $x, $y, $z, $rad);
	}

	public function getBlockWithoutVector($x, $y, $z, $positionfy = true){
		$b = $this->level->getBlock((int)$x, (int)$y, (int)$z);
		return BlockAPI::get($b[0], $b[1], $positionfy ? new Position($x, $y, $z, $this) : false);
	}
	
	/**
	 * Recommended to use {@link getBlockWithoutVector()} if you dont have the vector
	 * @param Vector3 $pos
	 * @return Block|false if failed
	 */
	public function getBlock(Vector3 $pos){
		if(!isset($this->level) or ($pos instanceof Position) and $pos->level !== $this){
			return false;
		}
		return $this->getBlockWithoutVector($pos->x, $pos->y, $pos->z);
	}

	public function setSpawn(Vector3 $pos){
		if(!isset($this->level)){
			return false;
		}
		$this->level->setData("spawnX", $pos->x);
		$this->level->setData("spawnY", $pos->y);
		$this->level->setData("spawnZ", $pos->z);
	}

	public function getTime(){
		return (int) ($this->time);
	}

	public function setTime($time){
		$this->startTime = $this->time = (int) $time;
		$this->startCheck = microtime(true);
		$this->checkTime();
	}

	public function checkTime(){
		if(!isset($this->level)){
			return false;
		}
		$now = microtime(true);
		if($this->stopTime){
			$time = $this->startTime;
		}else{
			$time = $this->startTime + ($now - $this->startCheck) * 20;
		}
		if($this->server->api->dhandle("time.change", ["level" => $this, "time" => $time]) !== false){ //send time to player every 5 ticks
			$this->time = $time;
			$pk = new SetTimePacket;
			$pk->time = (int) $this->time;
			$pk->started = $this->stopTime == false;
			$this->server->api->player->broadcastPacket($this->players, $pk);
		}else{
			$this->time -= 20 * 13;
		}
	}
	
	public function isTimeStopped(){
		return $this->stopTime;
	}
	
	public function stopTime(){
		$this->stopTime = true;
		$this->startCheck = 0;
		$this->checkTime();
	}

	public function startTime(){
		$this->stopTime = false;
		$this->startCheck = microtime(true);
		$this->checkTime();
	}

	public function getSeed(){
		if(!isset($this->level)){
			return false;
		}
		return (int) $this->level->getData("seed");
	}

	public function setSeed($seed){
		if(!isset($this->level)){
			return false;
		}
		$this->level->setData("seed", (int) $seed);
	}

	public function scheduleBlockUpdate(Position $pos, $delay, $type = BLOCK_UPDATE_SCHEDULED){
		if(!isset($this->level)){
			return false;
		}
		return $this->server->api->block->scheduleBlockUpdate($pos, $delay, $type);
	}
}
