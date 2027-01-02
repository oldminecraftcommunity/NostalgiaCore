<?php

class Chicken extends Animal{
	const TYPE = MOB_CHICKEN;
	public $timeUntilEgg;
	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.3, 0.7);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->timeUntilEgg = 6000 + $this->random->nextInt(6000);
		$this->setHealth($this->data["Health"] ?? 4, "generic", allowHarm: false);
		$this->setName('Chicken');
		$this->setSpeed(0.25);
		
		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.1));
	}

	public function isPlayerValid(Player $player){
		// Only wheat seeds lure chickens, but all four seeds work for breeding.
		return parent::isPlayerValid($player) && $player->getHeldItem()->getID() === WHEAT_SEEDS;
	}

	public function isFood($id){
		return $id === PUMPKIN_SEEDS || $id === MELON_SEEDS || $id === BEETROOT_SEEDS || $id === WHEAT_SEEDS;
	}
	
	public function updateEntityMovement(){
		parent::updateEntityMovement();
		
		if(!$this->onGround && $this->speedY < 0) $this->speedY *= 0.6;
	}

	public function update($now){
		parent::update($now);
		if(!$this->closed && !$this->dead && $this->check && !$this->isBaby() && --$this->timeUntilEgg <= 0){
			$this->dropAnEgg();
			$this->timeUntilEgg = 6000 + $this->random->nextInt(6000);
		}
	}
	
	public function fall(){} //chickens have no fall dmg?
	
	public function dropAnEgg(){
		if($this->closed){
			return;
		}
		$speedX = $this->random->nextFloat() * 0.2 - 0.1;
		$speedZ = $this->random->nextFloat() * 0.2 - 0.1;
		$this->server->api->entity->dropRawPos($this->level, $this->x, $this->y, $this->z, BlockAPI::getItem(EGG, 0, 1), $speedX, 0.2, $speedZ);
	}
	
	public function getDrops(){
		if($this->isBaby()) return parent::getDrops();
		// MCPE rolls again before each feather instead of drawing a total.
		$feathers = 0;
		while($feathers < $this->random->nextInt(3)){
			++$feathers;
		}
		return [
			[FEATHER, 0, $feathers],
			[$this->fire > 0 ? COOKED_CHICKEN : RAW_CHICKEN, 0, 1]
		];
	}

}
