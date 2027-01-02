<?php

class Cow extends Animal{
	const TYPE = MOB_COW;
	private $lastMilkedTick = 0;

	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.9, 1.3);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Cow");
		$this->setSpeed(0.2);
		$this->ai->addTask(new TaskRandomWalk(0.8));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
	}
	
	public function isFood($id){
		return $id === WHEAT;
	}
	
	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD && $this->counter - $this->lastMilkedTick > 20){
			$player = $e->player;
			$slot = $player->getHeldItem();
			if(($player->gamemode & 0x01) === 0 && $slot->getID() === BUCKET && $slot->getMetadata() === 0 && $slot->count > 0){
				$this->lastMilkedTick = $this->counter;
				if($slot->count === 1){
					$player->setSlot($player->slot, BlockAPI::getItem(BUCKET, 1, 1));
				}else{
					$player->consumeSingleItem();
					$player->addItem(BUCKET, 1, 1);
				}
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}
	
	public function getDrops(){
		return $this->isBaby() ? parent::getDrops() : [	
			[LEATHER, 0, $this->random->nextInt(3)],
			[($this->fire > 0 ? STEAK : BEEF), 0, 1 + $this->random->nextInt(3)]
		];
	}

}
