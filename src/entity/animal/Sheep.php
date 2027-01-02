<?php

class Sheep extends Animal{
	public $color;
	const TYPE = MOB_SHEEP;
	
	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.9, 1.3);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 8, "generic", allowHarm: false);
		$this->setName("Sheep");
		$this->data["Sheared"] = $this->data["Sheared"] ?? 0;
		$this->setColor($this->data["Color"] ?? $this->sheepColor());
		$this->setSpeed(0.25);
		
		$this->ai->addTask(new TaskRandomWalk(1.0));
		$this->ai->addTask(new TaskLookAtPlayer(6));
		$this->ai->addTask(new TaskPanic(1.5));
		$this->ai->addTask(new TaskEatTileGoal());
		$this->ai->addTask(new TaskLookAround());
		$this->ai->addTask(new TaskSwimming());
		$this->ai->addTask(new TaskTempt(1.0));
		$this->ai->addTask(new TaskMate(1.0));
		$this->ai->addTask(new TaskFollowParent(1.0));
	}
	
	public function spawnChild($mate)
	{
		$child = parent::spawnChild($mate);
		if($child instanceof Sheep){
			if($mate instanceof Sheep){
				$child->setColor($this->level->random->nextInt(2) ? $this->getColor() : $mate->getColor());
			}else{
				$child->setColor($this->getColor());
			}
		}
		return $child;
	}
	
	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Color"] = @$this->data["Color"];
		$data["Sheared"] = @$this->data["Sheared"];
		return $data;
	}
	
	public function eatGrass(){
		if($this->isBaby()){
			$this->setAge(min(0, $this->getAge() + 1200));
		}
		$this->setSheared(0);
	}
	
	public function setSheared($v = null){
		$this->data["Sheared"] = $v === null ? !$this->isSheared() : $v;
		$this->updateMetadata();
	}
	
	public function isSheared(){
		return $this->data["Sheared"];
	}
	
	public function getColor(){
		return $this->data["Color"]; //color === 16 -> color = 0, color === 17 -> color = 1 ...
	}
	
	public function switchColorMeta($meta){
		return ~$meta & 0x0F;
	}
	
	public function setColor($meta){
		$this->data["Color"] = $meta & 0x0F;
	}
	public function getDrops(){
		return ($this->isBaby() || $this->isSheared()) ? parent::getDrops() : [
			[WOOL, $this->getColor(), 1]
		];
	}
	
	public function isFood($id){
		return $id === WHEAT;
	}
	
	public function interactWith(Entity $e, $action){
		if($e->isPlayer() && $action === InteractPacket::ACTION_HOLD){
			$slot = $e->player->getHeldItem();
			if($slot->getID() === DYE && !$this->isSheared() && $slot->count > 0){
				$color = $this->switchColorMeta($slot->getMetadata());
				if($this->getColor() !== $color){
					$this->setColor($color);
					$this->updateMetadata();
					$e->player->consumeSingleItem();
					return true;
				}
			}else if($slot->getID() === SHEARS){
				if(!$this->isSheared() && !$this->isBaby()){
					$this->setSheared(1);
					// MCPE rolls again for each piece of wool, including the first.
					for($i = 0; $i <= $this->random->nextInt(3); ++$i){
						// The item's initial motion uses a separate random source.
						$speedX = lcg_value() * 0.2 - 0.1;
						$speedZ = lcg_value() * 0.2 - 0.1;
						$speedY = 0.2 + $this->random->nextFloat() * 0.05;
						$speedX += ($this->random->nextFloat() - $this->random->nextFloat()) * 0.1;
						$speedZ += ($this->random->nextFloat() - $this->random->nextFloat()) * 0.1;
						$this->server->api->entity->dropRawPos($this->level, $this->x, $this->y + 1.0, $this->z, BlockAPI::getItem(WOOL, $this->getColor(), 1), $speedX, $speedY, $speedZ);
					}
					$slot->hurtAndBreak(1, $e->player);
				}
				return true;
			}
		}
		return parent::interactWith($e, $action);
	}

	public function getMetadata(){
		$d = parent::getMetadata();
		if(!isset($this->data["Sheared"])){
			$this->data["Sheared"] = 0;
		}
		$d[16]["value"] = ($this->data["Sheared"] << 4) | ($this->getColor() & 0x0F);
		return $d;
	}
	
	public function sheepColor(){ //a method from 0.8.1
		return self::getSheepColor($this->random);
	}
	
	public function finalizeMobSpawn(){
		$this->setColor(Sheep::getSheepColor($this->random));
	}
	
	public static function getSheepColor($random){
		$color = $random->nextInt(100);
		if($color <= 4) return 15;
		if($color <= 9) return 7;
		if($color <= 14) return 8;
		if($color <= 17) return 12;
		return $random->nextInt(500) == 0 ? 6 : 0;
	}
}
