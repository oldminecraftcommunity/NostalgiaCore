<?php

class TaskLookAtPlayer extends TaskBase{
	public $target = false;
	public $distance;
	public function __construct($distance){
		$this->distance = $distance;
	}
	
	private function isBlocked(EntityAI $ai){
		return $ai->entity->inPanic || $ai->isStarted("TaskPanic") || $ai->isStarted("TaskMate") || $ai->isStarted("TaskTempt")
			|| $ai->isStarted("TaskEatTileGoal") || $ai->isStarted("TaskRandomWalk");
	}

	public function canBeExecuted(EntityAI $ai){
		$e = $ai->entity;
		if($this->isBlocked($ai) || $e->isMovingHorizontally() || $e->hasPath() || $e->level->random->nextFloat() >= 0.02) return false;
		$this->target = $this->findTarget($e, $this->distance);
		return $this->target instanceof Entity;
	}

	private function isValidTarget(Creature $e, $target){
		return $target instanceof Entity && !$target->dead && !$target->closed && $target->level === $e->level
			&& $target->isPlayer() && $target->player->spawned && $target->player->entity === $target
			&& ($e->level->entityList[$target->eid] ?? null) === $target;
	}

	protected function findTarget(Creature $e, $r){
		$nearest = false;
		$distance = $r * $r;
		foreach($e->level->players as $player){
			if(!$this->isValidTarget($e, $player->entity)) continue;
			$dist = $e->distanceSquared($player->entity);
			if($dist < $distance){
				$distance = $dist;
				$nearest = $player->entity;
			}
		}
		return $nearest;
	}

	public function onStart(EntityAI $ai){
		$this->selfCounter = 40 + $ai->entity->level->random->nextInt(40);
	}

	public function onUpdate(EntityAI $ai){
		if($this->isBlocked($ai) || !$this->isValidTarget($ai->entity, $this->target) || $ai->entity->distanceSquared($this->target) > $this->distance * $this->distance){
			$this->selfCounter = 0;
			return;
		}
		$ai->mobController->setLookPosition($this->target->x, $this->target->y + $this->target->getEyeHeight(), $this->target->z, 10, $ai->entity->getVerticalFaceSpeed());
		$this->selfCounter--;
	}
	
	public function onEnd(EntityAI $ai){
		$this->target = false;
	}
}

