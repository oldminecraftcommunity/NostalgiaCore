<?php

class TaskFleeSun extends TaskBase
{
	public $speedMultiplier;
	public $targetX = 0.0, $targetY = 0.0, $targetZ = 0.0;
	
	public function __construct($speed){
		$this->speedMultiplier = $speed;
	}
	
	public function getHidePos(EntityAI $ai){
		$e = $ai->entity;
		$random = $e->level->random;
		for($v4 = 10; $v4 > 0; --$v4){
			$x = (int) floor($e->x + $random->nextInt(20) - 10);
			$y = (int) floor($e->boundingBox->minY + $random->nextInt(6) - 3);
			$z = (int) floor($e->z + $random->nextInt(20) - 10);
			if(!$e->level->canSeeSky($x, $y, $z) && $e->getWalkTargetValue($x, $y, $z) < 0.0){
				$this->targetX = $x;
				$this->targetY = $y;
				$this->targetZ = $z;
				return true;
			}
		}
		return false;
	}
	
	public function onStart(EntityAI $ai){
		$this->selfCounter = 1;
		$e = $ai->entity;
		$ai->mobController->setMovingTarget($this->targetX, $this->targetY, $this->targetZ, $this->speedMultiplier);
	}
	
	public function onUpdate(EntityAI $ai){
		$e = $ai->entity;
		$dist2 = $e->distanceSquared($this->targetX, $this->targetY, $this->targetZ);
		if(!$e->level->isDay() || !$e->isOnFire() || $dist2 < 1.0 || $this->selfCounter > 200){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		++$this->selfCounter;
		$ai->mobController->setMovingTarget($this->targetX, $this->targetY, $this->targetZ, $this->speedMultiplier);
		return true;
	}
	
	public function onEnd(EntityAI $ai){
	}
	
	public function canBeExecuted(EntityAI $ai){
		$e = $ai->entity;
		if(!$e->level->isDay()) return false;
		if(!$e->isOnFire()) return false;
		if(!$e->level->canSeeSky((int) floor($e->x), (int) floor($e->boundingBox->minY), (int) floor($e->z))) return false;
		return $this->getHidePos($ai);
	}
}
