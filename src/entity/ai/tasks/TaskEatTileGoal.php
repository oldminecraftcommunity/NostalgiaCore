<?php

class TaskEatTileGoal extends TaskBase
{
	public function onStart(EntityAI $ai)
	{
		$this->selfCounter = 40;
		$ai->entity->path = null;
		$ai->mobController->updateMove = false;
		foreach($ai->entity->level->players as $player){
			if($player->hasEntity($ai->entity)) $player->entityQueueDataPacket(new EntityEventPacket($ai->entity->eid, EntityEventPacket::ENTITY_ANIM_10));
		}
	}

	public function onEnd(EntityAI $ai)
	{
		$this->selfCounter = 0;
	}

	public function onUpdate(EntityAI $ai)
	{
		if($ai->isStarted("TaskPanic")){
			$this->reset();
			return false;
		}

		if(--$this->selfCounter != 4) return;

		// In 0.8.1 tall grass can start the animation, but only the block below is eaten.
		$level = $ai->entity->level;
		$x = (int) floor($ai->entity->x);
		$y = (int) floor($ai->entity->y) - 1;
		$z = (int) floor($ai->entity->z);
		if($level->level->getBlockID($x, $y, $z) === GRASS){
			$pk = new LevelEventPacket;
			$pk->evid = 2001;
			$pk->x = $x;
			$pk->y = $y;
			$pk->z = $z;
			$pk->data = GRASS;
			ServerAPI::request()->api->player->broadcastPacket($level->players, $pk);
			$level->fastSetBlockUpdate($x, $y, $z, DIRT, 0);
			$ai->entity->eatGrass();
		}
	}

	public function canBeExecuted(EntityAI $ai)
	{
		if($ai->isStarted("TaskRandomWalk") || $ai->isStarted("TaskEatTileGoal")) return false;
		$bound = ($ai->entity instanceof Ageable && $ai->entity->isBaby()) ? 50 : 1000;
		if($ai->entity->level->random->nextInt($bound) != 0) return false;
		$x = (int) floor($ai->entity->x);
		$y = (int) floor($ai->entity->y);
		$z = (int) floor($ai->entity->z);
		[$id, $meta] = $ai->entity->level->level->getBlock($x, $y, $z);
		return ($id === TALL_GRASS && $meta == 1) || $ai->entity->level->level->getBlockID($x, $y - 1, $z) === GRASS;
	}

}

