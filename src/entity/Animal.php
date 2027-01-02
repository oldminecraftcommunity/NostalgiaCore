<?php

abstract class Animal extends PathfinderMob implements Ageable, Breedable{
	
	public $parent;
	public $inLove = 0; // Saved with the animal, not sent as entity metadata.
	public $age;
	public $loveTimeout;
	
	
	
	public $closestPlayerThatCanFeedEID = false;
	public $closestPlayerThatCanFeedDist = INF;
	
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->inLove = (int) ($data["InLove"] ?? 0);
		$age = (int) ($data["Age"] ?? 0);
		// Older NC saves counted adult age upwards. A breeding cooldown never exceeds 6000.
		$this->setAge($age > 6000 && !isset($data["InLove"]) ? 0 : $age);
		if(isset($this->data["IsBaby"]) && $this->data["IsBaby"] && $this->getAge() >= 0){
			$this->setAge(-24000);
		}
		$this->searchForClosestPlayers = true;
		$this->renderYawOffset = $this->yaw;
	}
	
	public function isPlayerValid(Player $player){
		return $player->spawned && $this->isFood($player->getHeldItem()->id) && !$player->entity->dead;
	}
	
	public function handlePrePlayerSearcher(){
		parent::handlePrePlayerSearcher();
		if($this->closestPlayerThatCanFeedEID !== false){
			$player = $this->level->entityList[$this->closestPlayerThatCanFeedEID] ?? false;
			if($player === false || !$this->isPlayerValid($player->player)){
				$this->closestPlayerThatCanFeedEID = false;
				$this->closestPlayerThatCanFeedDist = INF;
			}else{
				$dist = ($this->x - $player->x)*($this->x - $player->x) + ($this->y - $player->y)*($this->y - $player->y) + ($this->z - $player->z)*($this->z - $player->z);
				$this->closestPlayerThatCanFeedDist = $dist;
			}
		}
	}
	
	public function handlePlayerSearcher(Player $player, $dist){
		parent::handlePlayerSearcher($player, $dist);
		
		if($this->closestPlayerThatCanFeedDist >= $dist){
			if($this->isPlayerValid($player)){
				$this->closestPlayerThatCanFeedDist = $dist;
				$this->closestPlayerThatCanFeedEID = $player->entity->eid;
			}
		}
	}
	
	public function harm($dmg, $cause = "generic", $force = false){
		$ret = parent::harm($dmg, $cause, $force);
		$this->inPanic |= ($ret && is_numeric($cause));
		$this->resetInLove();
		return $ret;
	}
	
	public function useNewAi(){
		return true;
	}

	public function isBaby(){
		return $this->getAge() < 0;
	}
	
	public function breed($mate){
		if($this->server->dhandle("entity.animal.breed", ["parent" => $this, "parent2" => $mate]) !== false){
			$c = $this->spawnChild($mate);
			$c->parent = $this; //TODO save eid to avoid memory leaks?
			$this->server->api->entity->spawnToAll($c);
			return $c;
		}
		return false;
	}
	
	public function resetInLove(){
		$this->inLove = 0;
	}
	
	public function canMate($ent){
		return $ent->eid != $this->eid && $this->type === $ent->type && $this->isInLove() && $ent->isInLove();
	}
	
	public function update($now){
		parent::update($now);
		
		$age = $this->getAge();
		if($age < 0){
			$this->setAge($age + 1);
			if(!$this->isBaby()) $this->updateMetadata();
		}else if($age > 0){
			$this->setAge($age - 1);
		}else if($this->loveTimeout > 0){
			--$this->loveTimeout;
		}
		if($this->isInLove() && !isset($this->level->entitiesInLove[$this->eid])){
			$this->level->entitiesInLove[$this->eid] = true;
		}elseif(!$this->isInLove() && isset($this->level->entitiesInLove[$this->eid])){
			unset($this->level->entitiesInLove[$this->eid]);
		}
	}
	
	public function getAge(){
		return $this->age;
	}
	
	public function setAge($i){
		$this->age = $i;
		$this->loveTimeout = max(0, $i);
		if($i != 0) $this->resetInLove();
	}
	
	public function spawnChild($mate)
	{
		return $this->server->api->entity->add($this->level, $this->class, $this->type, [
			"x" => $this->x,
			"y" => $this->y,
			"z" => $this->z,
			"IsBaby" => true,
			"Age" => -24000,
		]);
	}
	
	public function getMetadata(){
		$d = parent::getMetadata();
		$d[14]["value"] = $this->isBaby();
		return $d;
	}
	
	public function createSaveData(){
		$data = parent::createSaveData();
		$data["IsBaby"] = $this->isBaby();
		$data["Age"] = $this->getAge();
		$data["InLove"] = $this->inLove;
		return $data;
	}
	
	public function isInLove(){
		return $this->inLove > 0;
	}
	
	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if($this->isFood($slot->getID()) && $this->getAge() == 0 && $this->loveTimeout <= 0){
				$e->player->consumeSingleItem();
				$this->inLove = 600;
				$this->setAttackTarget(null);
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}
	
	public function counterUpdate(){
		parent::counterUpdate();
		if($this->isInLove()){
			--$this->inLove;
		}
	}
	
	public function getDrops(){
		if($this->isBaby()){
			return [];
		}
		return parent::getDrops();
	}
	
	public function canSpawn(){
		$x = (int) floor($this->x);
		$y = (int) floor($this->y);
		$z = (int) floor($this->z);
		return $this->level->level->getBlockID($x, $y - 1, $z) == GRASS && $this->level->getRawBrightness($x, $y, $z) > 8 && parent::canSpawn();
	}
	
	public function getWalkTargetValue($x, $y, $z){
		if($this->level->level->getBlockID($x, $y - 1, $z) == GRASS){
			return 10.0;
		}
		return $this->level->getBrightness($x, $y, $z) - 0.5;
	}
	
	public function removeWhenFarAway(){
		return false;
	}
}
