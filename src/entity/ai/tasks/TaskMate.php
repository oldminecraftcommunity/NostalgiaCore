<?php

class TaskMate extends TaskBase
{
	public $speedMultiplier;
	public function __construct($speed){
		$this->speedMultiplier = $speed;
	}
	
	public $targetMateID;
	
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 60;
	}

	public function onEnd(EntityAI $ai)
	{
		$this->selfCounter = 0;
		$this->targetMateID = null;
	}

	public function onUpdate(EntityAI $ai)
	{
		$movTo = $ai->entity->level->entityList[$this->targetMateID] ?? false;
		if(!($movTo instanceof Animal) || $movTo->dead || !$ai->entity->canMate($movTo)){
			$this->reset();
			$this->onEnd($ai);
			return;
		}
		
		
		$ai->mobController->setLookPosition($movTo->x, $movTo->y + $movTo->getEyeHeight(), $movTo->z, 10, $ai->entity->getVerticalFaceSpeed());
		$ai->mobController->setMovingTarget($movTo->x, $movTo->y, $movTo->z, $this->speedMultiplier);
		
		if(--$this->selfCounter === 0){
			$this->createBaby($ai, $movTo);
		}
	}
	
	public function createBaby(EntityAI $ai, Entity $entpar2){
		$baby = $ai->entity->breed($entpar2);
		if($baby instanceof Animal){
			$ai->entity->loveTimeout = 6000;
			$entpar2->loveTimeout = 6000;
			$ai->entity->setAge(6000);
			$entpar2->setAge(6000);
			$baby->setAge(-24000);
		}
	}
	
	public function findMate(EntityAI $ai){
		$animal = $ai->entity;
		foreach($animal->level->getEntities($animal, $animal->boundingBox->grow(8, 8, 8)) as $candidate){
			if($candidate instanceof Animal && !$candidate->dead && $animal->canMate($candidate)){
				return $candidate->eid;
			}
		}
		return null;
	}
	
	public function canBeExecuted(EntityAI $ai)
	{
		return $ai->entity->isInLove() && ($this->targetMateID = $this->findMate($ai)) !== null;
	}
}

