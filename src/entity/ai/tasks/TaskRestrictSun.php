<?php

class TaskRestrictSun extends TaskBase
{
	public function onStart(EntityAI $ai){
		$this->selfCounter = 1;
		$ai->mobController->setAvoidSun(true);
	}
	
	public function onUpdate(EntityAI $ai){
		$this->selfCounter = 1;
		if(!$ai->entity->level->isDay()){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		return true;
	}
	
	public function onEnd(EntityAI $ai){
		$ai->mobController->setAvoidSun(false);
	}
	
	public function canBeExecuted(EntityAI $ai){
		return $ai->entity->level->isDay();
	}
}
