<?php

class Explosion{
	public static $enableExplosions = true;
	/** @var Level */
	public $level;
	/** @var Position */
	public $source;
	public $size;
	public $x, $y, $z;
	public $radius;
	public $setFire = false;
	public $affectedBlocks = [];
	public $stepLen = 0.3;
	private $rays = 16;
	private $air;
	private $nullPlayer;
	private $tool;
	
	public function __construct(Position $center, $size){
		$this->level = $center->level;
		$this->source = $center;
		$this->size = max($size, 0);
		$this->x = $center->x;
		$this->y = $center->y;
		$this->z = $center->z;
		$this->radius = $this->size;
		$this->air = BlockAPI::getItem(AIR, 0, 1);
		$this->nullPlayer = new PlayerNull();
		$this->tool = BlockAPI::getItem(DIAMOND_PICKAXE, 0, 1);
	}
	
	private function addAffected($x, $y, $z){
		$this->affectedBlocks["$x:$y:$z"] = [$x, $y, $z];
	}
	
	public function explode(){
		if($this->size < 0.1 or ServerAPI::request()->api->dhandle("entity.explosion", [
			"level" => $this->level,
			"source" => $this->source,
			"size" => $this->size
		]) === false){
			return false;
		}
		if(!self::$enableExplosions){
			return false;
		}
		//Ported from Explosion::explode (MCPE 0.8.1)
		for($xx = 0; $xx != 16; ++$xx){
			for($yy = 0; $yy != 16; ++$yy){
				for($zz = 0; $zz != 16; ++$zz){
					if($xx == 0 || $xx == 15 || $yy == 0 || $yy == 15 || $zz == 0 || $zz == 15){
						$v3 = ($yy / 15.0) * 2 - 1.0;
						$v4 = ($xx / 15.0) * 2 - 1.0;
						$v5 = ($zz / 15.0) * 2 - 1.0;
						$v6 = sqrt(($v3 * $v3) + ($v4 * $v4) + ($v5 * $v5));
						$v7 = $v4 / $v6;
						$v8 = $v3 / $v6;
						$v9 = $v5 / $v6;
						$v10 = $this->radius;
						$f = $this->level->random->nextFloat();
						$xc = $this->x;
						$yc = $this->y;
						$zc = $this->z;
						$i = $v10 * (($f * 0.6) + 0.7);
						while($i > 0.0){
							$bx = (int) floor($xc);
							$by = (int) floor($yc);
							$bz = (int) floor($zc);
							$tile = $this->level->level->getBlockID($bx, $by, $bz);
							if($tile <= 0){
								$this->addAffected($bx, $by, $bz);
							}else{
								$i -= (StaticBlock::getHardness($tile) / 5.0 + 0.3) * 0.3;
								if($i > 0.0){
									$this->addAffected($bx, $by, $bz);
								}
							}
							$xc += $v7 * 0.3;
							$yc += $v8 * 0.3;
							$zc += $v9 * 0.3;
							$i -= 0.225;
						}
					}
				}
			}
		}
		$v1 = $this->radius;
		$this->radius = $this->radius + $this->radius;
		$minX = (int) floor(($this->x - $this->radius) - 1.0);
		$maxX = (int) floor(($this->x + $this->radius) + 1.0);
		$minY = (int) floor(($this->y - $this->radius) - 1.0);
		$maxY = (int) floor(($this->y + $this->radius) + 1.0);
		$minZ = (int) floor(($this->z - $this->radius) - 1.0);
		$maxZ = (int) floor(($this->z + $this->radius) + 1.0);
		$bb = new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
		if($this->source instanceof Entity){
			$ents = $this->level->getEntities($this->source, $bb);
		}else{
			$ents = [];
			foreach($this->level->getEntitiesInAABB($bb) as $eid => $e){
				$ents[$eid] = $e;
			}
		}
		$startVec = new Vector3($this->x, $this->y, $this->z);
		foreach($ents as $e){
			if(!($e instanceof Entity) || $e->closed) continue;
			$dx = $e->x - $this->x;
			$dy = $e->y - $this->y;
			$dz = $e->z - $this->z;
			$distance = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
			$v59 = $distance / $this->radius;
			if($v59 <= 1.0){
				$distSq = $dx * $dx + $dy * $dy + $dz * $dz;
				$v64 = $distSq > 0 ? 1.0 / sqrt($distSq) : 0.0;
				$v65 = (1.0 - $v59) * $this->level->getSeenPercent($startVec, $e->boundingBox);
				$damage = (int) ((($v65 + ($v65 * $v65)) * 0.5 * 8.0 * $this->radius) + 1.0);
				if($damage > 0){
					$e->harm($damage, "explosion");
					$e->speedX += ($dx * $v64) * $v65;
					$e->speedY += ($dy * $v64) * $v65;
					$e->speedZ += ($dz * $v64) * $v65;
					if($e->isPlayer()){
						$pk = new SetEntityMotionPacket();
						$pk->eid = $e->eid;
						$pk->speedX = $e->speedX;
						$pk->speedY = $e->speedY;
						$pk->speedZ = $e->speedZ;
						$e->player->entityQueueDataPacket($pk);
					}
				}
			}
		}
		$this->radius = $v1;
		if($this->setFire){
			foreach($this->affectedBlocks as $pos){
				[$x, $y, $z] = $pos;
				$v71 = $this->level->level->getBlockID($x, $y, $z);
				$v72 = $this->level->level->getBlockID($x, $y - 1, $z);
				if(!$v71 && StaticBlock::getIsSolid($v72) && ($this->level->random->nextInt(3) == 0)){
					$this->level->level->setBlockID($x, $y, $z, FIRE);
				}
			}
		}
		$v38 = 0;
		foreach($this->affectedBlocks as $pos){
			[$x, $y, $z] = $pos;
			$id = $this->level->level->getBlockID($x, $y, $z);
			if($id > 0){
				$meta = $this->level->level->getBlockDamage($x, $y, $z);
				if($id !== TNT){
					$this->spawnResources($id, $meta, $x, $y, $z, 0.3);
				}
				$this->level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
				if($id === LEAVES){
					LeavesBlock::markLeavesNearby($this->level, $x, $y, $z);
				}
				if($id === TNT){
					TNTBlock::wasExploded($this->level, $x, $y, $z);
				}
			}
			++$v38;
		}
		$pk = new ExplodePacket;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->radius = $this->size;
		$pk->records = [];
		foreach($this->level->players as $player){
			$player->blockQueueDataPacket(clone $pk);
		}
		return true;
	}
	
	private function spawnResources($id, $meta, $x, $y, $z, $factor){
		$block = BlockAPI::get($id, $meta, new Position($x, $y, $z, $this->level));
		$dropz = $block->getDrops($this->tool, $this->nullPlayer);
		if(!is_array($dropz)) return;
		$api = ServerAPI::request()->api->entity;
		foreach($dropz as $drop){
			$dropId = $drop[0] & 0xFFFF;
			$dropMeta = $drop[1] & 0xFFFF;
			$count = $drop[2] ?? 1;
			for($i = 0; $i < $count; ++$i){
				if($this->level->random->nextFloat() <= $factor){
					$fx = $this->level->random->nextFloat() * 0.7 + 0.15;
					$fy = $this->level->random->nextFloat() * 0.7 + 0.15;
					$fz = $this->level->random->nextFloat() * 0.7 + 0.15;
					$vx = ($this->level->random->nextFloat() - $this->level->random->nextFloat()) * 0.1;
					$vz = ($this->level->random->nextFloat() - $this->level->random->nextFloat()) * 0.1;
					$api->dropRawPos($this->level, $x + $fx, $y + $fy, $z + $fz, BlockAPI::getItem($dropId, $dropMeta, 1), $vx, 0.2, $vz);
				}
			}
		}
	}
	
	/**
	 * @deprecated unused
	 */
	public static $specialDrops = [];
}
