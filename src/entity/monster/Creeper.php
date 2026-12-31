<?php
class Creeper extends Monster{
	const TYPE = MOB_CREEPER;
	const EXPL_TIME = 30;
	public $swellTime = 0;
	public $prevSwellTime = 0;
	public $field_C8C = -1;
	
	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 1.7);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 16, "generic", allowHarm: false);
		$this->setName("Creeper");
		$this->setSpeed(0.25);
		$this->swellTime = 0;
		$this->prevSwellTime = 0;
		$this->field_C8C = -1;
		$this->data["State"] = -1;
		// vanilla 0.8.1: Creeper uses the old AI (useNewAi() == 0),
		// swelling runs through Creeper::checkHurtTarget from PathfinderMob::updateAi.
	}
	
	public function getAttackDamage(){
		return 0;
	}
	
	public function getState(){
		return (int) ($this->data["State"] ?? -1);
	}
	
	public function setState($v){
		$this->data["State"] = $v;
		$this->updateMetadata();
	}
	
	public function getSwellDir(){
		return (int) ($this->data["State"] ?? -1);
	}
	
	public function getSwelling($a2 = 1.0){
		return ($this->prevSwellTime + (($this->swellTime - $this->prevSwellTime) * $a2)) / 28.0;
	}
	
	public function setSwellDir($a2){
		$this->setState($a2);
	}
	
	public function setIgnited($v = null){
		$this->setSwellDir($v === null ? ($this->getSwellDir() > 0 ? -1 : 1) : $v);
	}
	
	/**
	 * @return boolean
	 */
	public function isIgnited(){
		return $this->getSwellDir() > 0;
	}
	
	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if($slot->getID() === FLINT_AND_STEEL){
				if($this->getSwellDir() != 2){
					$this->setSwellDir(2);
				}
				$slot->hurtAndBreak(1, $e->player);
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}
	
	public function ignite(){
		$this->setSwellDir(1);
	}

	public function checkHurtTarget($a2, $radius){
		if(!($a2 instanceof Entity)){
			return;
		}
		$v6 = $this->getSwellDir();
		$swellDir = null;
		if($v6 > 0){
			if($radius >= 7.0){
				if($v6 != 2){
					$swellDir = -1;
				}else{
					$swellDir = 2;
				}
			}
		}elseif($radius >= 3.0){
			$swellDir = -1;
		}
		if($swellDir === null){
			if($v6 != 2){
				$swellDir = 1;
			}else{
				$swellDir = 2;
			}
		}
		$this->setSwellDir($swellDir);
		if($swellDir <= 0){
			$this->checkCantSeeTarget($a2, $radius);
		}else{
			++$this->swellTime;
			if($this->swellTime > 29){
				$this->explode();
			}
		}
	}
	
	public function checkCantSeeTarget($a2, $a3){
		if($this->swellTime > 0 && $this->getSwellDir() != 2){
			$this->setSwellDir(-1);
			$v4 = $this->swellTime - 1;
			if($v4 < 0){
				$v4 = 0;
			}
			$this->swellTime = $v4;
		}
	}
	
	public function update($now){
		$this->prevSwellTime = $this->swellTime;
		if(!$this->closed){
			if($this->getSwellDir() == 2){
				++$this->swellTime;
				if($this->swellTime > 29){
					$this->explode();
				}
			}
			// vanilla Creeper::tick: if(!isClient && !attackTarget) checkCantSeeTarget(0, 0.0)
			if(!$this->attackTarget){
				$this->checkCantSeeTarget(0, 0.0);
			}
		}
		parent::update($now);
	}
	
	public function explode(){
		if($this->closed || $this->dead){
			return false;
		}
		$this->setSwellDir(0);
		$explosion = new Explosion($this, 2.4);
		$this->close();
		$explosion->explode();
		return true;
	}
	
	public function getDrops(){
		return [
			[GUNPOWDER, 0, mt_rand(0,2)]
		];
	}
}
