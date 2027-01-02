<?php

class TaskFollowParent extends TaskBase
{
	public $speedMultiplier;
	public $ticksFollowing = 0;
	private $targetX, $targetY, $targetZ;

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
		if(!$this->canFollow($ai) || !($parent instanceof Animal) || $parent->closed || $parent->dead || $parent->level !== $e->level){
			$this->selfCounter = 0;
			return false;
		}
		$dist = $e->distanceSquared($parent);
		if($dist < 9 || $dist > 256){
			$this->selfCounter = 0;
			return false;
		}
		if(--$this->ticksFollowing <= 0){
			$this->ticksFollowing = 10;
			$this->targetX = $parent->x;
			$this->targetY = $parent->y;
			$this->targetZ = $parent->z;
		}
		// The controller consumes its target each tick between navigation updates.
		$ai->mobController->setMovingTarget($this->targetX, $this->targetY, $this->targetZ, $this->speedMultiplier);
		return true;
	}

	private function canFollow(EntityAI $ai){
		return $ai->entity->isBaby() && !$ai->entity->inPanic && !$ai->isStarted("TaskTempt");
	}
	
	public function canBeExecuted(EntityAI $ai)
	{
		$e = $ai->entity;
		if(!$this->canFollow($ai)) return false;
		$parent = null;
		$nearest = PHP_FLOAT_MAX;
		$range = $e->boundingBox->grow(8, 4, 8);
		// Include adults indexed in the next chunk whose hitboxes overlap the range.
		foreach($e->level->getEntitiesInAABB($range->grow(2, 0, 2)) as $candidate){
			if(!($candidate instanceof Animal) || $candidate->type !== $e->type || $candidate->closed || $candidate->dead || $candidate->isBaby()) continue;
			if(!$candidate->boundingBox->intersectsWith($range)) continue;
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
