<?php

class TaskTempt extends TaskBase
{
	public $speedMultiplier;
	public $targetDistance;
	private $cooldown = 0;

	public function __construct($speed){
		$this->speedMultiplier = $speed;
		$this->targetDistance = 10*10;
	}
	
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 1;
	}
	
	public function onEnd(EntityAI $ai)
	{
		$ai->entity->target = false;
		// 0.8.1 retries an eligible goal on the same tick it stops.
		$this->cooldown = $this->isBlocked($ai) ? 100 : 99;
	}
	
	public function onUpdate(EntityAI $ai)
	{
		if($this->isBlocked($ai) || !$this->tryTargeting($ai)){
			$this->selfCounter = 0;
			return false;
		}
		
		$target = $ai->entity->target;
		$ai->mobController->setLookPosition($target->x, $target->y + $target->getEyeHeight(), $target->z, 30, $ai->entity->getVerticalFaceSpeed());
		if($ai->entity->distanceSquared($target) >= 6.25){
			$ai->mobController->setMovingTarget($target->x, $target->y, $target->z, $this->speedMultiplier);
		}else{
			$ai->mobController->updateMove = false;
			$ai->mobController->headYawIsYaw = true;
		}
	}
	
	public function isTargetValid(EntityAI $ai){
		$e = $ai->entity;
		if($e->target instanceof Entity && !$e->target->closed && $e->target->isPlayer() && $e->isPlayerValid($e->target->player)){
			$t = $e->target;
			return $t->level === $e->level && $e->distanceSquared($t) < $this->targetDistance;
		}
		return false;
	}
	
	private function isBlocked(EntityAI $ai){
		return $ai->entity->inPanic || $ai->isStarted("TaskMate");
	}

	public function canBeExecuted(EntityAI $ai)
	{
		if($this->isBlocked($ai)) return false;
		if($this->cooldown > 0){
			--$this->cooldown;
			return false;
		}
		return $this->tryTargeting($ai);
	}
	
	public function tryTargeting(EntityAI $ai){
		$e = $ai->entity;
		// Level updates its nearest-player cache after AI runs. Check current positions first.
		$distance = $this->targetDistance;
		$e->target = false;
		foreach($e->level->players as $player){
			$entity = $player->entity;
			if(!$player->spawned || !($entity instanceof Entity) || $entity->dead || $entity->closed || $entity->level !== $e->level) continue;
			$dist = $e->distanceSquared($entity);
			if($dist < $distance){
				$distance = $dist;
				$e->target = $entity;
			}
		}
		// Only the nearest player's selected item matters.
		if($this->isTargetValid($ai)) return true;
		$e->target = false;
		return false;
	}
}
