<?php

class TaskBreakDoor extends TaskBase
{
	public $ticksLeft = 0;
	public $doorX = 0, $doorY = 0, $doorZ = 0;
	public $closeToTarget = false;
	public $targetX = 0.0, $targetZ = 0.0;
	
	private function findDoor(EntityAI $ai){
		$e = $ai->entity;
		if(!$e->isCollidedHorizontally) return false;
		if(!($e->target instanceof Entity)) return false;
		$dx = $e->target->x - $e->x;
		$dz = $e->target->z - $e->z;
		$len = sqrt($dx * $dx + $dz * $dz);
		if($len < 0.0001) return false;
		$fx = $e->x + ($dx / $len) * 0.8;
		$fz = $e->z + ($dz / $len) * 0.8;
		$cands = [
			[(int) floor($fx), (int) floor($e->y), (int) floor($fz)],
			[(int) floor($fx), (int) floor($e->y) + 1, (int) floor($fz)],
			[(int) floor($e->x), (int) floor($e->y), (int) floor($e->z)],
			[(int) floor($e->x), (int) floor($e->y) + 1, (int) floor($e->z)],
		];
		foreach($cands as $c){
			if($e->level->level->getBlockID($c[0], $c[1], $c[2]) == WOOD_DOOR_BLOCK && !DoorBlock::isOpen($e->level, $c[0], $c[1], $c[2])){
				$this->doorX = $c[0];
				$this->doorY = $c[1];
				$this->doorZ = $c[2];
				return true;
			}
		}
		return false;
	}
	
	public function onStart(EntityAI $ai){
		$this->selfCounter = 1;
		$this->ticksLeft = 240;
		$this->closeToTarget = false;
		$e = $ai->entity;
		$this->targetX = ($this->doorX + 0.5) - $e->x;
		$this->targetZ = ($this->doorZ + 0.5) - $e->z;
	}
	
	public function onUpdate(EntityAI $ai){
		$e = $ai->entity;
		if(((($this->doorZ + 0.5) - $e->z) * $this->targetZ + (($this->doorX + 0.5) - $e->x) * $this->targetX) < 0.0){
			$this->closeToTarget = true;
		}
		$dist2 = $e->distanceSquared($this->doorX, $this->doorY, $this->doorZ);
		if($this->closeToTarget || $this->ticksLeft < 0 || DoorBlock::isOpen($e->level, $this->doorX, $this->doorY, $this->doorZ) || $dist2 >= 4.0){
			$this->reset();
			$this->onEnd($ai);
			return false;
		}
		// BreakDoorGoal consumes one world random value per tick.
		$e->level->random->nextInt();
		--$this->ticksLeft;
		if($this->ticksLeft == 0){
			if($e->server->difficulty == 3){
				$e->level->fastSetBlockUpdate($this->doorX, $this->doorY, $this->doorZ, 0, 0, false);
			}
		}
		return true;
	}
	
	public function onEnd(EntityAI $ai){
	}
	
	public function canBeExecuted(EntityAI $ai){
		return $this->findDoor($ai);
	}
}
