<?php

/**
 * Vanilla 0.8.1 PathfinderMob.
 * Monsters (Zombie/Skeleton/PigZombie/Creeper) run the old AI via
 * PathfinderMob::updateAi() (useNewAi() == false), using Level::findPath (A*).
 */
abstract class PathfinderMob extends Creature{
	const MAX_TURN = 30.0;

	/** @var int vanilla attackTarget (EID) */
	public $attackTarget = 0;
	/** @var Path|null vanilla path (Living::$path reused) */
	public $_shouldHoldGround = 0;
	public $inPanicTicksMaybe = 0;
	public $maybeEntityWhichIsBeingLookedByThisEntity = 0;
	public $field_160 = 0;
	public $field_B64 = 0.0;
	public $field_B74 = 0.0;

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
	}

	/**
	 * vanilla Mob::useNewAi - monsters use the old AI in 0.8.1
	 */
	public function useNewAi(){
		return false;
	}

	public function getNoActionTime(){
		return $this->noActionTime;
	}

	public function isPathFinding(){
		return $this->path !== null;
	}

	public function setPath($a2){
		$this->path = $a2;
	}

	/**
	 * vanilla PathfinderMob::getAttackTarget
	 * @return Entity|null
	 */
	public function getAttackTarget(){
		if($this->attackTarget){
			$e = $this->server->api->entity->get($this->attackTarget);
			if($e instanceof Entity){
				return $e;
			}
			$this->attackTarget = 0;
		}
		return null;
	}

	public function setAttackTarget($entity){
		$this->attackTarget = $entity instanceof Entity ? $entity->eid : 0;
	}

	public function getWalkTargetValue($x, $y, $z){
		return 0.0;
	}

	public function canSpawn(){
		if(parent::canSpawn()){
			$x = (int) floor($this->x);
			$y = (int) floor($this->boundingBox->minY);
			$z = (int) floor($this->z);
			return $this->getWalkTargetValue($x, $y, $z) >= 0.0;
		}
		return false;
	}

	/**
	 * vanilla PathfinderMob::findAttackTarget
	 * @return Entity|null
	 */
	public function findAttackTarget(){
		return null;
	}

	public function checkHurtTarget($a2, $a3){
	}

	/**
	 * vanilla PathfinderMob::checkCantSeeTarget
	 */
	public function checkCantSeeTarget($a2, $a3){
		if($a3 > 32){
			$this->attackTarget = 0;
		}
	}

	public function shouldHoldGround(){
		return false;
	}

	/**
	 * vanilla Mob::getHeadHeight
	 */
	public function getHeadHeight(){
		return $this->height * 0.85;
	}

	/**
	 * vanilla Mob::lookAt(Entity*, float yawLimit, float pitchLimit)
	 */
	public function lookAt(Entity $a2, $a3, $a4){
		$v4 = $a2->x - $this->x;
		$v9 = $a2->z - $this->z;
		$v10 = ($a2->boundingBox->minY + $a2->boundingBox->maxY) * 0.5;
		$v11 = $this->getHeadHeight();
		$v12 = sqrt(($v9 * $v9) + ($v4 * $v4));
		$v13 = atan2($v9, $v4) * 180.0 / M_PI;
		$v14 = atan2($v10 - ($this->y + $v11), $v12);
		$pitch = $this->pitch;
		$v16 = $v14 * 180.0 / M_PI;
		$v17 = Utils::wrapAngleTo180($v16 - $pitch);
		$yaw = $this->yaw;
		$v19 = $v17;
		if($v17 > $a4){
			$v19 = $a4;
		}
		$v20 = -$a4;
		if($v19 >= $v20){
			$v20 = $v19;
		}
		$this->pitch = -($pitch + $v20);
		$v21 = Utils::wrapAngleTo180(($v13 - 90.0) - $yaw);
		if($v21 > $a3){
			$v21 = $a3;
		}
		$v22 = -$a3;
		if($v21 >= $v22){
			$v22 = $v21;
		}
		$this->yaw = $yaw + $v22;
	}

	/**
	 * vanilla Mob::getMaxHeadXRot
	 */
	public function getMaxHeadXRot(){
		return 40;
	}

	/**
	 * vanilla PathfinderMob::findRandomStrollLocation -
	 * 10 random samples in +-6 blocks, pick the one with the highest walkTargetValue.
	 */
	public function findRandomStrollLocation(){
		$v1 = -99999.0;
		$v2 = -1;
		$v5 = 10;
		$v6 = -1;
		$v21 = -1;
		$v20 = 0;
		do{
			$posX = $this->x;
			$v8 = $this->random->nextInt(13);
			$v9 = (int)floor($posX + $v8 - 6.0);
			$posY = $this->y;
			$v11 = $v9;
			$v12 = $this->random->nextInt(7);
			$v13 = (int)floor($posY + $v12 - 3.0);
			$posZ = $this->z;
			$v15 = $v13;
			$v16 = $this->random->nextInt(13);
			$v17 = (int)floor($posZ + $v16 - 6.0);
			$v18 = $this->getWalkTargetValue($v11, $v15, $v17);
			if($v18 > $v1){
				$v1 = $v18;
				$v2 = $v17;
				$v6 = $v11;
				$v21 = $v15;
				$v20 = 1;
			}
			--$v5;
		}while($v5);
		if($v20){
			$this->setPath($this->level->findPathXYZ($this, $v6, $v21, $v2, 10.0, 1, 0, 0, 1));
		}
	}

	/**
	 * vanilla Mob::updateAi - base random wander used when no path is active.
	 */
	public function mobUpdateAi(){
		$this->moveStrafing = 0.0;
		$this->moveForward = 0.0;
		if($this->random->nextFloat() < 0.02){
			$v4 = $this->level->getNearestPlayer($this->x, $this->y, $this->z, 8.0);
			if($v4 !== null && $v4 !== false){
				$this->maybeEntityWhichIsBeingLookedByThisEntity = $v4->entity->eid;
				$this->field_160 = $this->random->nextInt(20) + 10;
			}else{
				$this->field_B64 = ($this->random->nextFloat() - 0.5) * 20.0;
			}
		}
		$m = $this->maybeEntityWhichIsBeingLookedByThisEntity;
		if($m){
			$entity = null;
			if(isset($this->level->entityList[$m])){
				$p = $this->level->entityList[$m];
				$entity = $p instanceof Entity ? $p : $p->entity;
			}
			$this->maybeEntityWhichIsBeingLookedByThisEntity = 0;
			$v7 = $entity;
			if($entity !== null){
				$this->lookAt($v7, 10.0, $this->getMaxHeadXRot());
				$v10 = $this->field_160;
				$this->field_160 = $v10 - 1;
				$distSqr = (($v7->x - $this->x) * ($v7->x - $this->x)) + (($v7->y - $this->y) * ($v7->y - $this->y)) + (($v7->z - $this->z) * ($v7->z - $this->z));
				if($v10 <= 0 || $v7->dead || $distSqr > 64.0){
					$entityId = 0;
				}else{
					$entityId = $v7->eid;
				}
				$this->maybeEntityWhichIsBeingLookedByThisEntity = $entityId;
			}
		}else{
			if($this->random->nextFloat() < 0.05){
				$this->field_B64 = ($this->random->nextFloat() - 0.5) * 20.0;
			}
			$this->yaw = $this->yaw + $this->field_B64;
			$this->pitch = $this->field_B74;
		}
		if($this->inWater || $this->inLava){
			$this->ai->mobController->setJumping($this->random->nextFloat() < 0.8);
		}
	}

	/**
	 * vanilla PathfinderMob::updateAi - the old-AI step monsters actually run.
	 */
	public function updateAi(){
		$v5 = null;
		$target = null;

		if($this->inPanicTicksMaybe > 0){
			$this->inPanicTicksMaybe -= 1;
		}
		$this->_shouldHoldGround = $this->shouldHoldGround() ? 1 : 0;
		if($this->attackTarget){
			$entity = $this->getAttackTarget();
			$target = $entity;
			if($entity !== null && !$entity->closed && !$entity->dead && $entity->health > 0){
				$this->attackTarget = $target->eid;
				$dx = $target->x - $this->x;
				$dy = $target->y - $this->y;
				$dz = $target->z - $this->z;
				$v26 = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
				$v27 = $this->canSee($target);
				if($v27){
					$this->checkHurtTarget($target, $v26);
				}else{
					$this->checkCantSeeTarget($target, $v26);
				}
				// An attack can remove the mob, e.g. when a creeper explodes.
				if($this->closed) return;
			}else{
				$target = null;
				$this->attackTarget = 0;
			}
		}else{
			$v5 = $this->findAttackTarget();
			$target = $v5;
			if($v5 !== null){
				$this->setPath($this->level->findPath($this, $v5, 16.0, 1, 0, 0, 1));
				$this->attackTarget = $v5->eid;
			}
		}
		if($this->_shouldHoldGround || !$target || ($this->path !== null && $this->random->nextInt(20))){
			if(!$this->_shouldHoldGround && ((($this->path === null && !($this->random->nextInt(180))) || !($this->random->nextInt(120)) || ($this->inPanicTicksMaybe > 0 && ($this->inPanicTicksMaybe & 7) == 1)) && $this->noActionTime <= 99)){
				$this->findRandomStrollLocation();
			}
		}else{
			$this->setPath($this->level->findPath($this, $target, 16.0, 1, 0, 0, 1));
		}
		$v9 = (int)floor($this->boundingBox->minY + 0.5);
		$this->pitch = 0.0;
		if($this->path !== null && $this->random->nextInt(100)){
			$isPathing = false;
			$v34 = $this->path->currentPos($this);
			$v30 = $this->width + $this->width;

			$x = $v34->x;
			$y = $v34->y;
			$i = $v34->z;
			while(((($y - $y) * ($y - $y)) + (($this->x - $x) * ($this->x - $x))) + (($this->z - $i) * ($this->z - $i)) < ($v30 * $v30)){
				$this->path->next();
				if($this->path->isDone()){
					$this->setPath(null);
					$isPathing = false;
					goto LABEL_62;
				}
				$v34 = $this->path->currentPos($this);
				$x = $v34->x;
				$y = $v34->y;
				$i = $v34->z;
			}
			$isPathing = true;
LABEL_62:
			$this->ai->mobController->setJumping(false);
			if($isPathing){
				$v15 = $y - $v9;
				$v16 = atan2($i - $this->z, $x - $this->x);
				$v17 = (($v16 * 180.0 / M_PI) - 90.0) - $this->yaw;
				// vanilla: moveForward = getSpeed(); travel applies walkingSpeedModifier.
				// Server merges the modifier into aiMoveSpeed, so set both.
				$this->setAIMoveSpeed($this->getSpeed() * $this->getWalkingSpeedModifier());
				$this->moveForward = $this->getSpeed();
				while($v17 < -180.0){
					$v17 = $v17 + 360.0;
				}
				while($v17 >= 180.0){
					$v17 = $v17 - 360.0;
				}
				if($v17 > 30.0){
					$v17 = 30.0;
				}else if($v17 < -30.0){
					$v17 = -30.0;
				}
				$this->yaw = $v17 + $this->yaw;
				if($this->_shouldHoldGround){
					if($target !== null){
						$v20 = atan2($target->z - $this->z, $target->x - $this->x);
						$v21 = ($v20 * 180.0 / M_PI) - 90.0;
						$v22 = $this->yaw - $v21;
						$this->yaw = $v21;
						$v24 = ($v22 + 90.0 * M_PI) / 180.0;
						$this->moveStrafing = -(sin($v24) * $this->moveForward);
						$this->moveForward = cos($v24) * $this->moveForward;
					}
				}
				if($v15 > 0.0){
					$this->ai->mobController->setJumping(true);
				}
			}
			if($target !== null){
				$this->lookAt($target, 30.0, 30.0);
			}
			if($this->isCollidedHorizontally && !$this->isPathFinding()){
				$this->ai->mobController->setJumping(true);
			}

			if(($this->inWater || $this->inLava) && $this->random->nextFloat() < 0.8){
				$this->ai->mobController->setJumping(true);
			}
		}else{
			$this->mobUpdateAi();
			$this->setPath(null);
		}
	}

	/**
	 * vanilla PathfinderMob::getWalkingSpeedModifier (old AI branch)
	 */
	public function getWalkingSpeedModifier(){
		if($this->useNewAi()){
			return 0.7;
		}
		$wsm = parent::getSpeedModifer();
		$v3 = $wsm;
		if($this->inPanicTicksMaybe > 0){
			return $wsm + $wsm;
		}
		return $v3;
	}
}
