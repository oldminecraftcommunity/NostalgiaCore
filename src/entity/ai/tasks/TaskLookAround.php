<?php

class TaskLookAround extends TaskBase
{
	public $lookOffsetX, $lookOffsetZ;
	
	public function onStart(EntityAI $ai)
	{
		$random = $ai->entity->level->random;
		$v = (M_PI * 2) * $random->nextFloat();
		$this->lookOffsetX = cos($v);
		$this->lookOffsetZ = sin($v);
		// 0.8.1 starts at 20-39 and still looks when the counter is zero.
		$this->selfCounter = 21 + $random->nextInt(20);
	}

	public function onEnd(EntityAI $ai)
	{
	}

	private function isBlocked(EntityAI $ai){
		return $ai->entity->inPanic || $ai->isStarted("TaskLookAtPlayer") || $ai->isStarted("TaskAttackPlayer") || $ai->isStarted("TaskRangedAttack")
			|| $ai->isStarted("TaskMate") || $ai->isStarted("TaskTempt") || $ai->isStarted("TaskEatTileGoal") || $ai->isStarted("TaskRandomWalk");
	}

	public function canBeExecuted(EntityAI $ai)
	{
		return !$this->isBlocked($ai) && !$ai->entity->isMoving() && !$ai->entity->hasPath() && $ai->entity->level->random->nextFloat() < 0.02;
	}
	
	public function onUpdate(EntityAI $ai)
	{
		if($this->isBlocked($ai)){
			$this->selfCounter = 0;
			return;
		}
		--$this->selfCounter;
		$ai->mobController->setLookPosition($ai->entity->x + $this->lookOffsetX, $ai->entity->y + $ai->entity->getEyeHeight(), $ai->entity->z + $this->lookOffsetZ, 10, $ai->entity->getVerticalFaceSpeed());
	}
}
