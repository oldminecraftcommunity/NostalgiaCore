<?php

class TaskRangedAttack extends \TaskBase
{
	public $server;
	public $attackCounter = 0;
	public $seenTicks = 0;
	public $rangeSquared = 0;
	public function __construct($speed, $range){
		$this->speedMultiplier = $speed;
		$this->rangeSquared = $range*$range;
		$this->server = ServerAPI::request();
	}
	
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 1;
	}

	public function onEnd(EntityAI $ai)
	{
		$ai->entity->target = false;
		
	}

	public function onUpdate(EntityAI $ai)
	{
		if(!$this->isTargetValid($ai)){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		--$this->attackCounter;
		if($ai->canSee($ai->entity->target)){
			++$this->seenTicks;
		}else{
			$this->seenTicks = 0;
		}
		
		
		$dist = $ai->entity->distanceSquared($ai->entity->target);
		
		if($dist > 100 || $this->seenTicks < 20){
			$ai->mobController->setMovingTarget($ai->entity->target->x, $ai->entity->target->y, $ai->entity->target->z, $this->speedMultiplier);
		}else{
			$ai->mobController->headYawIsYaw = true;
		}
		
		$ai->mobController->setLookPosition($ai->entity->target->x, $ai->entity->target->y + 0.12, $ai->entity->target->z, 10, $ai->entity->getVerticalFaceSpeed());
		
		if($this->attackCounter <= 0 && $this->seenTicks > 0 && $dist < 100){
			$this->rangedAttack($ai->entity, $ai->entity->target);
			$this->attackCounter = 60;
		}
	}
	
	public function rangedAttack($selfEntity, $target){
		//Ported from Skeleton::checkHurtTarget / Arrow::Arrow(Level*, Mob*, float) (MCPE 0.8.1)
		$v10 = deg2rad($selfEntity->yaw);
		$v11 = cos($v10);
		$v15 = sin($v10);
		$posX = $selfEntity->x - $v11 * 0.16;
		$posY = $selfEntity->y + $selfEntity->getEyeHeight() - 0.1;
		$posZ = $selfEntity->z - $v15 * 0.16;
		$xd = $target->x - $selfEntity->x;
		$zd = $target->z - $selfEntity->z;
		$targetHead = $target->isPlayer() ? 0.12 : $target->getEyeHeight(); //Player::getHeadHeight() = 0.12, Mob::getHeadHeight() = entityHeight * 0.85
		$v9 = (($target->y + $targetHead) - 0.7) - $posY;
		$v10dist = sqrt(($xd * $xd) + ($zd * $zd));
		if($v10dist < 0.0000001){
			return;
		}
		$d = [
			"x" => $posX,
			"y" => $posY,
			"z" => $posZ,
			"yaw" => $selfEntity->yaw,
			"pitch" => $selfEntity->pitch
		];
		/**
		 * @var Arrow $arrow
		 */
		$arrow = $this->server->api->entity->add($selfEntity->level, ENTITY_OBJECT, OBJECT_ARROW, $d);
		$arrow->shotByEntity = true;
		$arrow->shooterEID = $selfEntity->eid;
		$arrow->shoot($xd, $v9 + $v10dist * 0.2, $zd, 1.6, 32.0);
		$this->server->api->entity->spawnToAll($arrow);
		$selfEntity->yaw = rad2deg(atan2($zd, $xd)) - 90.0;
	}
	
	public function isTargetValid(EntityAI $ai){
		$e = $ai->entity;
		if($e->target instanceof Entity && !$e->target->closed && !$e->target->dead){
			$t = $e->target;
			$xDiff = ($t->x - $e->x);
			$yDiff = ($t->y - $e->y);
			$zDiff = ($t->z - $e->z);
			return ($xDiff*$xDiff + $yDiff*$yDiff + $zDiff*$zDiff) <= $this->rangeSquared;
		}
		return false;
	}
	
	public function tryTargeting(EntityAI $ai){
		$e = $ai->entity;
		if($e->target instanceof Entity){
			$t = $e->target;
			$xDiff = ($t->x - $e->x);
			$yDiff = ($t->y - $e->y);
			$zDiff = ($t->z - $e->z);
			if(($xDiff*$xDiff + $yDiff*$yDiff + $zDiff*$zDiff) <= $this->rangeSquared){
				return true;
			}
		}

		$closestTarget = $e->findAttackTarget();
		
		if($closestTarget != null){
			$e->target = $closestTarget;
			return true;
		}
		return false;
	}
	
	
	public function canBeExecuted(EntityAI $ai)
	{
		return $this->tryTargeting($ai);
	}

}

