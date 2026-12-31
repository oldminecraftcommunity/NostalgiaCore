<?php
class Skeleton extends Monster{
	const TYPE = MOB_SKELETON;
	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 1.99);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Skeleton");
		$this->ai->removeTask("TaskAttackPlayer");
		$this->setSpeed(0.25);
		
		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskRangedAttack(1.0, 16));
		$this->ai->addTask(new TaskRestrictSun());
		$this->ai->addTask(new TaskFleeSun(1.0));
	}
	
	public function getAttackDamage(){
		return 0;
	}
	
	public $skyCheckCounter = 0;
	public function updateBurning(){
		++$this->skyCheckCounter;
		if($this->skyCheckCounter % 2 != 0 && $this->level->isDay() && $this->getBrightness(1) > 0.5 && !$this->isOnFire()){
			if($this->level->canSeeSky((int) floor($this->x), (int) floor($this->y), (int) floor($this->z))){
				$this->setOnFire(8);
			}
		}
		return false;
	}
	
	public function updateEntityMovement(){
		$this->updateBurning();
		return parent::updateEntityMovement();
	}
	
	public function getDrops(){
		$v4 = $this->random->nextInt(3);
		$v6 = $this->random->nextInt(3);
		return [
			[ARROW, 0, $v4],
			[BONE, 0, $v6]
		];
	}
}