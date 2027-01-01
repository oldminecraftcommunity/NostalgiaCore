<?php
class Zombie extends Monster{
	const TYPE = MOB_ZOMBIE;
	function __construct(Level $level, $eid, $class, $type = 0, $data = array()){
		$this->setSize(0.6, 1.85);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 12, "generic", allowHarm: false);
		$this->setName("Zombie");
		$this->setSpeed(0.23);
		$this->attackDamage = 4;
		// vanilla 0.8.1: Zombie uses the old AI (useNewAi == false),
		// its goalSelector entries are registered but never tick.
	}

	public function getArmorValue(){
		return 2;
	}

	public $skyCheckCounter = 0;
	public function updateBurning(){
		++$this->skyCheckCounter;
		if(($this->skyCheckCounter & 1) != 0 && !$this->inWater && !$this->isOnFire() && $this->level->isDay() && $this->getBrightness(1) > 0.5){
			if($this->level->canSeeSky((int) floor($this->x), (int) floor($this->y), (int) floor($this->z))){
				$this->setOnFire(8);
				$this->updateMetadata();
				return true;
			}
		}
		return false;
	}

	public function getAttackDamage(){
		return $this->attackDamage;
	}

	public function updateEntityMovement(){
		$this->updateBurning();
		return parent::updateEntityMovement();
	}

	public function getDrops(){
		$drops = [];
		// vanilla: (genrand_int32() << 30) == 0  =>  1/4 chance
		if(($this->random->nextInt() & 3) == 0){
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
