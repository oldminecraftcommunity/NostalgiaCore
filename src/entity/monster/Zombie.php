<?php
class Zombie extends Monster{
	const TYPE = MOB_ZOMBIE;
	function __construct(Level $level, $eid, $class, $type = 0, $data = array()){
		$this->setSize(0.6, 1.85);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 12, "generic", allowHarm: false);
		$this->setName("Zombie");
		$this->setSpeed(0.23);
		
		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskAttackPlayer(1.0, 16));
		$this->ai->addTask(new TaskBreakDoor());
	}
	
	public function getArmorValue(){
		return 2;
	}
	
	public $skyCheckCounter = 0;
	public function updateBurning(){
		++$this->skyCheckCounter;
		if(($this->skyCheckCounter & 1) != 0 && $this->level->isDay() && !$this->isBaby()){
			if($this->getBrightness(1.0) > 0.5){
				if(!$this->isOnFire()){
					$x = (int) floor($this->x);
					$y = (int) floor($this->y);
					$z = (int) floor($this->z);
					if($this->level->canSeeSky($x, $y, $z)){
						$this->setOnFire(8);
					}
				}
			}
		}
		return false;
	}
	
	public function getAttackDamage(){
		return 4;
	}

	public function updateEntityMovement(){
		$this->updateBurning();
		return parent::updateEntityMovement();
	}
	
	public function getDrops(){
		$drops = [];
		if(($this->random->gen() & 3) == 0){
			$drops[] = [FEATHER, 0, 1];
		}
		if($this->random->nextInt(40) == 0){
			$drops[] = [CARROT, 0, 1];
		}
		if($this->random->nextInt(40) == 0){
			$drops[] = [POTATO, 0, 1];
		}
		return $drops;
	}
}