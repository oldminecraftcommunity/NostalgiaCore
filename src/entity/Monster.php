<?php
class Monster extends PathfinderMob{
	
	public $closestPlayerToAttackEID = false;
	public $closestPlayerToAttackDist = INF;
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
	}
	
	public function getAttackDamage(){
		return 2;
	}
	
	public function getAttackTime(){
		return 20;
	}
	
	public function harm($dmg, $cause = "generic", $force = false){
		$ret = parent::harm($dmg, $cause, $force);
		if($ret && is_numeric($cause)){
			$a2 = $this->server->api->entity->get($cause);
			if($a2 instanceof Entity && $a2->eid != $this->eid && $a2->eid != $this->rider && $a2->eid != $this->riding){
				$this->target = $a2;
			}
		}
		return $ret;
	}
	
	public function getCreatureBaseType(){
		return 1;
	}
	
	public function findAttackTarget(){
		$np = $this->level->getNearestPlayer($this->x, $this->y, $this->z, 16.0);
		if(!$np || !($np->entity instanceof Entity) || !$this->canSee($np->entity)){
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
	 * 
	 * @see Entity::attackEntity()
	 */
	public function attackEntity($entity, $distance){
		if($distance < 2.0 && $entity->boundingBox->maxY > $this->boundingBox->minY && $entity->boundingBox->minY < $this->boundingBox->maxY){
			$entity->harm($this->getAttackDamage(), $this->eid);
			return true;
		}else{
			return false;
		}
	}
	
	public function isPlayerValid(Player $player){
		return $player->spawned && !$player->entity->dead;
	}
	
	public function handlePrePlayerSearcher(){
		parent::handlePrePlayerSearcher();
		if($this->closestPlayerToAttackEID !== false){
			$player = $this->level->entityList[$this->closestPlayerToAttackEID] ?? false;
			if($player === false || !$this->isPlayerValid($player->player)){
				$this->closestPlayerToAttackEID = false;
				$this->closestPlayerToAttackDist = INF;
			}else{
				$dist = ($this->x - $player->x)*($this->x - $player->x) + ($this->y - $player->y)*($this->y - $player->y) + ($this->z - $player->z)*($this->z - $player->z);
				$this->closestPlayerToAttackDist = $dist;
			}
		}
	}
	
	public function handlePlayerSearcher(Player $player, $dist){
		parent::handlePlayerSearcher($player, $dist);
		
		if($this->closestPlayerToAttackDist >= $dist){
			if($this->isPlayerValid($player)){
				$this->closestPlayerToAttackDist = $dist;
				$this->closestPlayerToAttackEID = $player->entity->eid;
			}
		}
	}
	
}
