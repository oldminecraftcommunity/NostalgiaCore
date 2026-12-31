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
			$v7 = $random->genRandInt() % 0x14;
			$v10 = (int) floor(($e->x + $v7) - 10.0);
			$v11 = $random->genRandInt() % 6;
			$v14 = (int) floor(($e->boundingBox->minY + $v11) - 3.0);
			$v15 = $random->genRandInt() % 0x14;
			$v16 = (int) floor(($e->z + $v15) - 10.0);
			if(!$e->level->canSeeSky($v10, $v14, $v16) && $e->getWalkTargetValue($v10, $v14, $v16) < 0.0){
				$this->targetX = $v10;
				$this->targetY = $v14;
				$this->targetZ = $v16;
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
