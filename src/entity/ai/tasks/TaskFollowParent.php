<?php

class TaskFollowParent extends TaskBase
{
	public $speedMultiplier;
	public $ticksFollowing = 0;
	public function __construct($speed){
		$this->speedMultiplier = $speed;
	}
	
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 1;
		$this->ticksFollowing = 0;
	}
	
	public function onEnd(EntityAI $ai)
	{
		$this->selfCounter = 0;
		$ai->entity->parent = null;
	}
	
	public function onUpdate(EntityAI $ai)
	{
		$e = $ai->entity;
		$parent = $e->parent;
		if(!$e->isBaby() || !($parent instanceof Entity) || $parent->dead){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		$dist = $e->distanceSquared($parent);
		if($dist < 9 || $dist > 256){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		--$this->ticksFollowing;
		if($this->ticksFollowing <= 0){
			$this->ticksFollowing = 10;
			$ai->mobController->setMovingTarget($parent->x, $parent->y, $parent->z, $this->speedMultiplier);
		}
		return true;
	}
	
	public function canBeExecuted(EntityAI $ai)
	{
		$e = $ai->entity;
		if(!$e->isBaby()) return false;
		$parent = null;
		$nearest = PHP_FLOAT_MAX;
		foreach($e->level->getEntities($e, $e->boundingBox->grow(8, 4, 8)) as $candidate){
			if(!($candidate instanceof Animal) || $candidate->type !== $e->type || $candidate->isBaby()) continue;
			$distance = $e->distanceSquared($candidate);
			if($distance <= $nearest){
				$nearest = $distance;
				$parent = $candidate;
			}
		}
		if($parent === null || $nearest < 9.0) return false;
		$e->parent = $parent;
		return true;
	}
}
