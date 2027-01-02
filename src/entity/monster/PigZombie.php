<?php
class PigZombie extends Monster{ //TODO extends zombie
	const TYPE = MOB_PIGMAN;
	public $anger = 0;
	public $angrySoundCounter = 0;
	public $noAttackTime = 60;

	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.3, 1.95);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 12, "generic", allowHarm: false);
		$this->setName("Pigman");
		$this->setSpeed(0.25);
		$this->isImmuneToFire = true;
		$this->attackDamage = 5;
		$this->anger = (int) ($this->data["Anger"] ?? 0);
		$this->angrySoundCounter = 0;
		$this->noAttackTime = 60;
	}

	public function getAttackDamage(){
		return $this->attackDamage;
	}

	public function getAttackTime(){
		return 40;
	}

	/**
	 * vanilla PigZombie::alert
	 */
	public function alert(Entity $a2){
		$this->setAttackTarget($a2);
		$this->anger = 400 * $this->random->nextInt(400);
		$this->angrySoundCounter = $this->random->nextInt(40);
	}

	/**
	 * vanilla PigZombie::findAttackTarget -
	 * calm pigmen only aggro players within 5 blocks, angry ones within 16.
	 */
	public function findAttackTarget(){
		if($this->noAttackTime != 0){
			return null;
		}
		$atk = parent::findAttackTarget();
		if($atk === null){
			return null;
		}
		if(!$this->anger){
			$dx = $atk->x - $this->x;
			$dy = $atk->y - $this->y;
			$dz = $atk->z - $this->z;
			if(sqrt($dx * $dx + $dy * $dy + $dz * $dz) >= 5.0){
				return null;
			}
		}
		return $atk;
	}

	public function update($now){
		if($this->noAttackTime > 0){
			--$this->noAttackTime;
		}
		if($this->angrySoundCounter > 0){
			--$this->angrySoundCounter;
		}
		parent::update($now);
	}

	public function harm($dmg, $cause = "generic", $force = false){
		$a2 = null;
		$alertTarget = null;
		if(is_numeric($cause)){
			$e = $this->server->api->entity->get($cause);
			if($e instanceof Entity){
				$a2 = $e;
			}
		}
		if($a2 !== null){
			$alertTarget = $a2;
			$shooter = null;
			if($a2 instanceof Arrow && $a2->shooterEID != 0){
				$shooter = $this->server->api->entity->get($a2->shooterEID);
				if($shooter instanceof Entity && $shooter->isPlayer()){
					$alertTarget = $shooter;
				}
			}
			$isPlayerAttacker = $alertTarget instanceof Entity && $alertTarget->isPlayer();
			if($isPlayerAttacker){
				foreach($this->level->getEntities($this, $this->boundingBox->grow(12.0, 12.0, 12.0)) as $p){
					if($p instanceof PigZombie){
						$p->alert($alertTarget);
					}
				}
			}
		}
		$ret = parent::harm($dmg, $cause, $force);
		if($ret && $alertTarget !== null){
			$this->setAttackTarget($alertTarget);
		}
		return $ret;
	}

	public function canSpawn(){
		if($this->server->difficulty <= 0) return false;
		if(!$this->level->isUnobstructed($this->boundingBox)) return false;
		$cubes = $this->level->getCubes($this, $this->boundingBox);
		return count($cubes) == 0;
	}

	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Anger"] = $this->anger;
		return $data;
	}

	public function getDrops(){
		return [
			[GOLD_INGOT, 0, $this->random->nextInt(2)]
		];
	}
}
