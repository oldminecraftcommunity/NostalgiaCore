<?php
class Spider extends Monster{
	const TYPE = MOB_SPIDER;
	
	function __construct(Level $level, $eid, $class, $type = 0, $data = array()){
		$this->setSize(1.4, 0.9);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 8, "generic", allowHarm: false);
		$this->setName("Spider");
		$this->setSpeed(0.3);
		if(!isset($this->data["State"])){
			$this->data["State"] = 0;
		}
		$this->ai->addTask(new TaskRandomWalk(1.2));
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskAttackPlayer(1.2, 16)); 
	}
	
	public function getAttackDamage(){
		return 2;
	}
	
	public function isClimbing(){
		return (((int) ($this->data["State"] ?? 0)) & 1) != 0;
	}
	
	public function setClimbing($a2){
		$v = (int) ($this->data["State"] ?? 0);
		$nv = $a2 ? ($v | 1) : ($v & ~1);
		if($nv !== $v){
			$this->data["State"] = $nv;
			$this->updateMetadata();
		}
	}
	
	public function updateEntityMovement(){
		$ret = parent::updateEntityMovement();
		$this->setClimbing($this->isCollidedHorizontally);
		return $ret;
	}
	
	public function findAttackTarget(){
		if($this->getBrightness(1.0) >= 0.5){
			return null;
		}
		return parent::findAttackTarget();
	}
	
	public function attackEntity($entity, $distance){
		if($this->getBrightness(1.0) <= 0.5 || $this->random->nextInt(100)){
			if($distance <= 2.0 || $distance >= 6.0 || $this->random->nextInt(10) != 0){
				return parent::attackEntity($entity, $distance);
			}elseif($this->onGround){
				$diffX = $entity->x - $this->x;
				$diffZ = $entity->z - $this->z;
				$dist = sqrt($diffX*$diffX + $diffZ*$diffZ);
				$this->speedY = 0.4;
				$this->speedX = ($this->speedX * 0.2) + (($diffX / $dist) * 0.5) * 0.8;
				$this->speedZ = ($this->speedZ * 0.2) + (($diffZ / $dist) * 0.5) * 0.8;
			}
		}else{
			$this->target = false;
		}
		return false;
	}
	
	public function isOnLadder(){
		return $this->isClimbing();
	}
	
	public function getDrops(){
		return [
			[STRING, 0, $this->random->nextInt(3)]
		];
	}
}
