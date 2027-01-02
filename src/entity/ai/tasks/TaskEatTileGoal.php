<?php

class TaskEatTileGoal extends TaskBase
{
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 40;
		foreach($ai->entity->level->players as $player){
			if($player->hasEntity($ai->entity)) $player->entityQueueDataPacket(new EntityEventPacket($ai->entity->eid, EntityEventPacket::ENTITY_ANIM_10));
		}
	}

	public function onEnd(EntityAI $ai)
	{
		
	}

	public function onUpdate(EntityAI $ai)
	{
		if($ai->isStarted("TaskPanic")){
			$this->reset();
			return false;
		}		

		if (--$this->selfCounter == 4)
		{
			//Ported from EatTileGoal::tick (MCPE 0.8.1)
			$v4 = (int) floor($ai->entity->x);
			$v5 = (int) floor($ai->entity->y);
			$v6 = (int) floor($ai->entity->z);
			[$id, $meta] = $ai->entity->level->level->getBlock($v4, $v5, $v6);
			if($id === TALL_GRASS && $meta == 1){
				$ai->entity->level->fastSetBlockUpdate($v4, $v5, $v6, AIR, 0, true);
				$ai->entity->eatGrass();
			}else if($ai->entity->level->level->getBlockID($v4, $v5 - 1, $v6) === GRASS){
				$ai->entity->level->fastSetBlockUpdate($v4, $v5 - 1, $v6, DIRT, 0, true);
				$ai->entity->eatGrass();
			}
		}
	}

	public function canBeExecuted(EntityAI $ai)
	{
		if($ai->isStarted("TaskRandomWalk") || $ai->isStarted("TaskEatTileGoal")) return false;
		$bound = ($ai->entity instanceof Ageable && $ai->entity->isBaby()) ? 50 : 1000;
		if($ai->entity->level->random->nextInt($bound) != 0) return false;
		$v6 = (int) floor($ai->entity->x);
		$v7 = (int) floor($ai->entity->y);
		$v8 = (int) floor($ai->entity->z);
		$idm = $ai->entity->level->level->getBlock($v6, $v7, $v8);
		if($idm[0] !== TALL_GRASS){
			return $ai->entity->level->level->getBlockID($v6, $v7 - 1, $v8) === GRASS;
		}
		if($idm[1] != 1){
			return $ai->entity->level->level->getBlockID($v6, $v7 - 1, $v8) === GRASS;
		}
		return true;
	}

}

