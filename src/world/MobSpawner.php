<?php

class MobSpawner{
	public static $spawnAnimals = true, $spawnMobs = true, $maxMobsNearPlayerAtOnce = 10;
	private $server;
	public $level;
	public $totalMobsPerPlayer;
	public $playerAffectedEIDS = [];
	public $entityAffectedPlayers = [];
	public static $MOB_LIMIT = 50;
	
	/**
	 * Sorted map of chunk position key => bool, mirrors std::map<ChunkPos, bool>.
	 * Key is (chunkX << 16) | chunkZ which preserves ChunkPos::operator< order for 0..15 coords.
	 * @var array
	 */
	public static $chunksToPoll = [];
	public static $_D6E4E9EC = 0;
	
	public function __construct(Level $level){
		$this->server = ServerAPI::request();
		$this->level = $level;
	}
	
	public function countEntities(){
		return $this->level->totalMobsAmount;
	}
	
	/**
	 * Vanilla Mob::checkDespawn(Mob* source)
	 */
	public function checkDespawn(Living $living){
		$source = $this->level->getNearestPlayer($living->x, $living->y, $living->z, -1.0);
		if($source === null){
			return false;
		}
		$sx = (is_object($source) && isset($source->entity) && is_object($source->entity)) ? $source->entity : $source;
		$v4 = $living->removeWhenFarAway();
		$v5 = $sx->x - $living->x;
		$posZ = $sx->z;
		$v7 = $sx->y - $living->y;
		$v8 = $v4;
		$v9 = (($v7 * $v7) + ($v5 * $v5)) + (($posZ - $living->z) * ($posZ - $living->z));
		if($v4){
			if($v9 > 9216.0){
				return true;
			}
		}
		if($living->noActionTime <= 600 || ($living->random->nextInt() % 0x320) || !$v8 || $v9 <= 1024.0){
			$living->noActionTime = 0;
		}else{
			return true;
		}
		return false;
	}
	
	/**
	 * Legacy entry point (Level now calls MobSpawner::tick directly).
	 */
	public function handle(){
		$spawnMonsters = self::$spawnMobs;
		if($spawnMonsters) $spawnMonsters = $this->server->difficulty > 0;
		$spawnAnimals = self::$spawnAnimals;
		if($spawnAnimals) $spawnAnimals = ($this->level->getTime() % 400) <= 1;
		return self::tick($this->level, $spawnMonsters, $spawnAnimals);
	}
	
	/**
	 * Vanilla MobSpawner::addMob
	 */
	public static function addMob(Level $level, $entity, $x, $y, $z, $yaw, $pitch, $force){
		$entity->moveTo($x, $y, $z, $yaw, $pitch);
		if($force || $entity->canSpawn()){
			$level->addEntity($entity);
			self::finalizeMobSettings($entity, $level, $x, $y, $z);
			return true;
		}
		return false;
	}
	
	/**
	 * Vanilla MobSpawner::finalizeMobSettings
	 */
	public static function finalizeMobSettings($a1, $a2, $a3, $a4, $a5){
		$a1->finalizeMobSpawn();
		self::makeBabyMob($a1, 0.5);
	}
	
	/**
	 * Vanilla MobSpawner::getRandomPosWithin
	 */
	public static function getRandomPosWithin(Level $a2, $startChunkX, $startChunkZ){
		return [
			$startChunkX + ($a2->random->genRandInt() & 0xf),
			($a2->random->genRandInt() & 0x7f),
			$startChunkZ + ($a2->random->genRandInt() & 0xf)
		];
	}
	
	/**
	 * Vanilla MobSpawner::isSpawnPositionOk
	 */
	public static function isSpawnPositionOk(MobCategory $a1, Level $level, $x, $y, $z){
		if($a1->material === Material::$water){
			if(!$level->getMaterial($x, $y, $z)->isLiquid){
				return false;
			}
		}else{
			if(!$level->isSolidBlockingTile($x, $y - 1, $z)){
				return false;
			}
			if($level->isSolidBlockingTile($x, $y, $z)){
				return false;
			}
			if($level->getMaterial($x, $y, $z)->isLiquid){
				return false;
			}
		}
		return !$level->isSolidBlockingTile($x, $y + 1, $z);
	}
	
	/**
	 * Vanilla MobSpawner::makeBabyMob
	 */
	public static function makeBabyMob($a1, $chance){
		static $randomInstance2 = null;
		if($randomInstance2 === null){
			$randomInstance2 = new MTRandom(0x5DEEA8F);
		}
		if($a1->getCreatureBaseType() == 2){
			if(($randomInstance2->genRandInt() * 2.3283064365386963e-10) < $chance){
				$a1->setAge(-24000);
			}
		}
	}
	
	/**
	 * Vanilla MobSpawner::postProcessSpawnMobs
	 */
	public static function postProcessSpawnMobs(Level $a2, Biome $a3, $a4, $a5, $a6, $a7, $a8){
		if(MobCategory::$creature === null) MobCategory::initMobCategories();
		$v61 = $a3->getMobs(MobCategory::$creature);
		if(!empty($v61)){
			while(true){
				$v26 = $a8->nextFloat();
				if($v26 >= $a3->getCreatureProbability()){
					break;
				}
				
				$totalrarity = 0;
				foreach($v61 as $msd){
					$totalrarity += $msd->rarity;
				}
				
				$v30 = $a2->random->genRandInt() % $totalrarity;
				$data = null;
				foreach($v61 as $i){
					$v30 -= $i->rarity;
					if($v30 < 0){
						$data = $i;
						break;
					}
				}
				if($data === null){
					break;
				}
				$min = $data->min;
				$v33 = $data->max + 1 - $min;
				$v60 = $min + ($a8->genRandInt() % $v33);
				$v58 = $a4 + ($a8->genRandInt() % $a6);
				$v34 = 0;
				$v35 = $v58;
				$v59 = ($a8->genRandInt() % $a7) + $a5;
				$v50 = $v59;
				while(true){
					$v55 = $v34;
					if($v34 < $v60){
						$v56 = 4;
						while(true){
							$top = $a2->getTopSolidBlock($v35, $v50);
							$v43 = false;
							if(self::isSpawnPositionOk(MobCategory::$creature, $a2, $v35, $top, $v50)){
								$mob = MobFactory::CreateMob($data->mobtype, $a2);
								if($mob === null){
									if(!(--$v56)){
										$v34 = $v55 + 1;
										continue 2;
									}
									continue;
								}
								$mob->moveTo($v35 + 0.5, $top, $v50 + 0.5, $a8->nextFloat() * 360.0, 0.0);
								$a2->addEntity($mob);
								$v43 = true;
								self::finalizeMobSettings($mob, $a2, $v35 + 0.5, $top, $v50 + 0.5);
							}
							$v35 += ($a8->genRandInt() % 5) - ($a8->genRandInt() % 5);
							$v50 += ($a8->genRandInt() % 5) - ($a8->genRandInt() % 5);
							$v44 = $a4 + $a6;
							$v45 = $a5 + $a6;
							while($v35 < $a4 || $v35 >= $v44 || $v50 < $a5 || $v50 >= $v45){
								$v46 = $v58 + ($a8->genRandInt() % 5);
								$v35 = $v46 - ($a8->genRandInt() % 5);
								$v47 = $v59 + ($a8->genRandInt() % 5);
								$v48 = $a8->genRandInt() % 5;
								$v50 = $v47 - $v48;
							}
							if($v43){
								$v34 = $v55 + 1;
								continue 2;
							}
							if(!(--$v56)){
								$v34 = $v55 + 1;
								continue 2;
							}
						}
					}else{
						break;
					}
				}
			}
		}
	}
	
	/**
	 * Vanilla MobSpawner::tick
	 */
	public static function tick(Level $level, $hostiles, $animals){
		if(!($hostiles || $animals)){
			return 0;
		}
		if(MobCategory::$monster === null) MobCategory::initMobCategories();
		if($animals){
			self::$chunksToPoll = [];
			$v5 = 0;
			do{
				self::$chunksToPoll[((($v5 >> 4) << 16) | ($v5 & 0xf))] = false;
				++$v5;
			}while($v5 != 256);
			$hostiles = false;
		}else{
			self::$chunksToPoll = [];
			$players = array_values($level->players);
			if(++self::$_D6E4E9EC >= count($players)){
				self::$_D6E4E9EC = 0;
			}
			if(count($players) > 0){
				$v9 = $players[self::$_D6E4E9EC];
				$v10 = $v9->entity->x * 0.0625;
				$v11 = (int) $v10;
				if($v10 < (float) $v11) --$v11;
				$v12 = $v9->entity->z * 0.0625;
				$v13 = (int) $v12;
				if($v12 < (float) $v13) --$v13;
				for($i = -8; $i != 9; ++$i){
					$v15 = -8;
					$v16 = $v13 - 8;
					do{
						if((($i + $v11) >= 0 && ($i + $v11) <= 15) && $v16 >= 0 && $v16 <= 15){
							self::$chunksToPoll[((($i + $v11) << 16) | $v16)] = false;
						}
						++$v15;
						++$v16;
					}while($v15 != 9);
				}
				ksort(self::$chunksToPoll);
			}
		}
		
		$v48 = $level->getSharedSpawnPos();
		if(!is_object($v48)){
			$v48 = new Vector3(0, 0, 0);
		}
		$chunkKeys = array_keys(self::$chunksToPoll);
		$chunkCount = count($chunkKeys);
		$v17 = 0;
		$v38 = 0;
		while(true){
			if($v17 >= 3){
				return $v38;
			}
			$v18 = MobCategory::$values[$v17];
			if($v18->field_10){
				if(!$animals){
					++$v17;
					continue;
				}
			}elseif(!$hostiles){
				++$v17;
				continue;
			}
			if($level->countInstanceOfBaseType($v18->id) <= $v18->maxCountInChunkMaybe){
				$chunkIndex = 0;
				$needNewBase = true;
				while(true){
					if($needNewBase){
						$needNewBase = false;
						$chunkIndex = 0;
					}
					$foundBase = false;
					while($chunkIndex < $chunkCount){
						$key = $chunkKeys[$chunkIndex];
						$v49 = self::getRandomPosWithin($level, 16 * ($key >> 16), 16 * ($key & 0xffff));
						$x = $v49[0];
						$y = $v49[1];
						$z = $v49[2];
						if(!$level->isSolidBlockingTile($x, $y, $z) && $v18->material === $level->getMaterial($x, $y, $z)){
							$foundBase = true;
							break;
						}
						++$chunkIndex;
					}
					if(!$foundBase){
						break;
					}
					$v39 = 0;
					$v44 = 3;
					while(true){
						$v34 = $x;
						$zz = $z;
						$v45 = 4;
						$rarity = -128;
						$v41 = 0;
						$v40 = 999;
						$a2a = 0;
						$retry55 = false;
						$nextChunk = false;
						$restart28 = false;
						while(true){
							$v34 += ($level->random->genRandInt() % 6) - ($level->random->genRandInt() % 6);
							$level->random->genRandInt();
							$level->random->genRandInt();
							$zz += ($level->random->genRandInt() % 6) - ($level->random->genRandInt() % 6);
							if(self::isSpawnPositionOk($v18, $level, $v34, $y, $zz)){
								$v22 = $v34 + 0.5;
								$v23 = $zz + 0.5;
								$v24 = (float) $y;
								if($level->getNearestPlayer($v22, $v24, $v23, 24.0) === null){
									$dx = $v22 - $v48->x;
									$dy = $v24 - $v48->y;
									$dz = $v23 - $v48->z;
									if(($dx * $dx + $dy * $dy + $dz * $dz) >= 576.0){
										if($rarity < 0){
											$a1 = $level->getRandomMobSpawnAt($v18, $v34, $y, $zz);
											$rarity = $a1->rarity;
											$a2a = $a1->mobtype;
											$limit = (int) ((((float) $rarity * 1.5) * $v18->maxCountInChunkMaybe) / Biome::$defaultTotalEnemyWeight);
											if($a1->rarity < 0 || ($v18 === MobCategory::$monster && $level->countInstanceOfType($a1->mobtype) >= $limit)){
												if(!(--$v44)){
													$nextChunk = true;
													break;
												}
												$retry55 = true;
												break;
											}
											$min = $a1->min;
											$v33 = $a1->max + 1 - $a1->min;
											$v40 = $min + ($level->random->genRandInt() % $v33);
										}
										$mob = MobFactory::getStaticTestMob($a2a, $level);
										if($mob){
											$mob->moveTo($v22, $v24, $v23, 0.0, 0.0);
											if($mob->canSpawn()){
												$v28 = MobFactory::CreateMob($a2a, $level);
												if($v28){
													$v29 = $level->random->nextFloat();
													$v30 = self::addMob($level, $v28, $v22, $v24, $v23, $v29 * 360.0, 0.0, false);
													if($v30){
														++$v41;
														if(++$v39 >= $v28->getMaxSpawnClusterSize()){
															$v38 += $v39;
															$restart28 = true;
															break;
														}
													}else{
														$v28->close();
													}
													$v38 += $v39;
												}
											}
										}
									}
								}
							}
							if(!(--$v45) || $v41 > $v40){
								if(!(--$v44)){
									$nextChunk = true;
									break;
								}
								$retry55 = true;
								break;
							}
						}
						if($retry55){
							continue;
						}
						if($restart28){
							$needNewBase = true;
							break;
						}
						if($nextChunk){
							++$chunkIndex;
							break;
						}
					}
					if($needNewBase){
						continue;
					}
					continue;
				}
			}
			++$v17;
		}
	}
}
