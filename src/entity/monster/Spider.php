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
		// vanilla 0.8.1: Spider uses the old AI (PathfinderMob::updateAi)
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

	/**
	 * vanilla Spider::findAttackTarget - brightness >= 0.5 means no aggro
	 */
	public function findAttackTarget(){
		if($this->getBrightness(1.0) >= 0.5){
			return null;
		}
		$np = $this->level->getNearestPlayer($this->x, $this->y, $this->z, 16.0);
		if($np === null || $np === false || !($np->entity instanceof Entity) || !$this->canSee($np->entity)){
			return null;
		}
		return $np->entity;
	}

	/**
	 * vanilla Spider::checkHurtTarget - occasionally leaps at the target
	 */
	public function checkHurtTarget($a2, $a3){
		if(!($a2 instanceof Entity)){
			return;
		}
		if($this->getBrightness(1.0) <= 0.5 || $this->random->nextInt(100)){
			if($a3 <= 2.0 || $a3 >= 6.0 || $this->random->nextInt(10) != 0){
				parent::checkHurtTarget($a2, $a3);
			}elseif($this->onGround){
				$diffX = $a2->x - $this->x;
				$diffZ = $a2->z - $this->z;
				$this->speedY = 0.4;
				$dist2 = sqrt(($diffX * $diffX) + ($diffZ * $diffZ));
				$this->speedX = ($this->speedX * 0.2) + (($diffX / $dist2) * 0.5) * 0.8;
				$this->speedZ = ($this->speedZ * 0.2) + (($diffZ / $dist2) * 0.5) * 0.8;
			}
		}else{
			$this->attackTarget = 0;
		}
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
