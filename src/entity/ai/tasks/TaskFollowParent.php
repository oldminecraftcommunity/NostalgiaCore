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
		$v2 = null;
		$v4 = PHP_FLOAT_MAX;
		$bb = $e->boundingBox;
		$aabb = new AxisAlignedBB($bb->minX - 8.0, $bb->minY - 4.0, $bb->minZ - 8.0, $bb->maxX + 8.0, $bb->maxY + 4.0, $bb->maxZ + 8.0);
		foreach($e->level->getEntitiesOfType($e->getEntityTypeId(), $aabb) as $v16){
			if($v16 instanceof Animal && $v16->getAge() >= 0){
				$v17 = $e->distanceSquared($v16);
				if($v17 <= $v4){
					$v4 = $v17;
					$v2 = $v16;
				}
			}
		}
		if($v2 !== null){
			if($v4 < 9.0){
				return false;
			}
			$e->parent = $v2;
			return true;
		}
		return false;
	}
}
