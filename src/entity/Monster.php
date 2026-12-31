<?php
class Monster extends PathfinderMob{

	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->attackDamage = 2;
		$this->lastHurtByMaybe = 0;
	}

	public $attackDamage = 2;
	public $lastHurtByMaybe = 0;

	public function getAttackDamage(){
		return $this->attackDamage;
	}

	public function getAttackTime(){
		return 20;
	}

	/**
	 * vanilla Monster::hurt - retarget the attacker
	 */
	public function harm($dmg, $cause = "generic", $force = false){
		$ret = parent::harm($dmg, $cause, $force);
		if($ret && is_numeric($cause)){
			$a2 = $this->server->api->entity->get($cause);
			if($a2 instanceof Entity && $a2->eid != $this->eid && $a2->eid != $this->rider && $a2->eid != $this->riding){
				// vanilla: attackTarget = 0 then = attacker->entityId
				$this->attackTarget = 0;
				$this->setAttackTarget($a2);
				if($a2 instanceof Creature){
					// vanilla: if(a2->isMob()) setLastHurtByMob
					$this->lastHurtByMaybe = $a2->eid;
				}
			}
		}
		return $ret;
	}

	public function getCreatureBaseType(){
		return 1;
	}

	/**
	 * vanilla Monster::aiStep - updateAttackAnim + bright areas raise noActionTime faster
	 */
	public function updateEntityMovement(){
		if($this->getBrightness(1) > 0.5){
			$this->noActionTime += 2;
		}
		return parent::updateEntityMovement();
	}

	public function findAttackTarget(){
		$np = $this->level->getNearestPlayer($this->x, $this->y, $this->z, 16.0);
		if($np === null || $np === false || !($np->entity instanceof Entity) || !$this->canSee($np->entity)){
			return null;
		}
		return $np->entity;
	}

	public function isDarkEnoughToSpawn(){
		$x = (int) floor($this->x);
		$y = (int) floor($this->boundingBox->minY);
		$z = (int) floor($this->z);

		$b = $this->level->getSkyBrightness($x, $y, $z);
		if($b > ($this->random->nextInt() & 0x1F)){
			return false;
		}
		$rb = $this->level->getRawBrightness($x, $y, $z);
		return $rb <= ($this->random->nextInt() & 7);
	}

	public function canSpawn(){
		if($this->isDarkEnoughToSpawn()){
			return parent::canSpawn();
		}
		return false;
	}

	public function getWalkTargetValue($x, $y, $z){
		return 0.5 - $this->level->getBrightness($x, $y, $z);
	}

	/**
	 * vanilla Monster::doHurtTarget
	 */
	public function doHurtTarget($a2){
		return $a2->harm($this->getAttackDamage(), $this->eid);
	}

	/**
	 * vanilla Monster::checkHurtTarget - melee attack within 2 blocks,
	 * vertical bounding-box overlap required, cooldown = getAttackTime().
	 */
	public function checkHurtTarget($a2, $radius){
		if(!($a2 instanceof Entity)){
			return;
		}
		if($this->attackTimeout <= 0 && $radius < 2.0 && $a2->boundingBox->maxY > $this->boundingBox->minY && $a2->boundingBox->minY < $this->boundingBox->maxY){
			$v5 = $this->getAttackTime();
			$this->attackTimeout = $v5;
			$this->doHurtTarget($a2);
		}
	}
}
