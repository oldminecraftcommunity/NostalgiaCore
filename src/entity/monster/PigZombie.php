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
		$this->anger = (int) ($this->data["Anger"] ?? 0);
		$this->angrySoundCounter = 0;
		$this->noAttackTime = 60;
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskAttackPlayer(1.0, 16));
	}
	
	public function getAttackDamage(){
		return 5;
	}
	
	public function getAttackTime(){
		return 40;
	}
	
	public function alert(Entity $a2){
		$this->target = $a2;
		$this->anger = 400 * $this->random->nextInt(400);
		$this->angrySoundCounter = $this->random->nextInt(40);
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
			$this->target = $alertTarget;
		}
		return $ret;
	}
	
	public function isPlayerValid(Player $player){
		if($this->noAttackTime != 0){
			return false;
		}
		if(!parent::isPlayerValid($player)){
			return false;
		}
		if($this->anger){
			return true;
		}
		$dx = $player->entity->x - $this->x;
		$dy = $player->entity->y - $this->y;
		$dz = $player->entity->z - $this->z;
		return ($dx * $dx + $dy * $dy + $dz * $dz) < 25.0;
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
