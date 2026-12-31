<?php

class FallingSand extends Entity{
	const TYPE = FALLING_SAND;
	const CLASS_TYPE = ENTITY_FALLING;
	
	public $fallTime = 0;
	
	public function __construct($level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
		$this->field_FC = true;
		if(!isset($this->data["Tile"])){
			$this->data["Tile"] = 0;
		}
		if(!isset($this->data["Data"])){
			$this->data["Data"] = 0;
		}
		if(!isset($this->data["Time"])){
			$this->data["Time"] = 0;
		}
		$this->fallTime = $this->data["Time"];
		$this->setHealth(PHP_INT_MAX, "generic", allowHarm: false);
		$this->height = 0.98;
		$this->width = 0.98;
		$this->yOffset = $this->height / 2;
		$this->hasGravity = true;
		$this->gravity = 0.04;
	}
	
	public function isPickable(){
		return !$this->dead;
	}
	public function spawn($player)
	{
		if(!$player->hasEntity($this)){
			$player->addEntity($this);
			$pk = new AddEntityPacket();
			$pk->eid = $this->eid;
			$pk->type = $this->type;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->speedX = $this->speedX;
			$pk->speedY = $this->speedY;
			$pk->speedZ = $this->speedZ;
			$pk->did = -($this->data["Tile"] | ($this->data["Data"] << 16));
			$player->entityQueueDataPacket($pk);
			$this->sendLinkPackets($player);
			return true;
		}
		return false;
	}
	
	public function createSaveData(){
		$data = parent::createSaveData();
		$data["Tile"] = $this->data["Tile"];
		$data["Data"] = $this->data["Data"];
		$data["Time"] = $this->fallTime;
		return $data;
	}
	
	public function update($now){
		if($this->closed) return;
		
		if($this->data["Tile"] == AIR) {
			$this->close();
			return;
		}
		
		$this->speedY -= 0.04;
		$this->lastX = $this->x;
		$this->lastY = $this->y;
		$this->lastZ = $this->z;
		++$this->fallTime;
		$this->move($this->speedX, $this->speedY, $this->speedZ);
		$this->speedX *= 0.98;
		$this->speedY *= 0.98;
		$this->speedZ *= 0.98;
		
		$x = (int) floor($this->x);
		$y = (int) floor($this->y);
		$z = (int) floor($this->z);
		
		if($this->fallTime == 1){
			if($this->level->level->getBlockID($x, $y, $z) != $this->data["Tile"]){
				$this->close();
				return;
			}
			$this->level->fastSetBlockUpdate($x, $y, $z, 0, 0, true);
		}
		if($this->onGround){
			$this->speedX *= 0.7;
			$this->speedZ *= 0.7;
			$this->speedY *= -0.5;
			$this->close();
			$blockAt = $this->level->level->getBlockID($x, $y, $z);
			if(!($blockAt == 0 || StaticBlock::getIsReplaceable($blockAt))){
				ServerAPI::request()->api->entity->drop(new Position($this->x, $this->y, $this->z, $this->level), BlockAPI::getItem($this->data["Tile"], $this->data["Data"], 1));
				return;
			}
			$this->level->fastSetBlockUpdate($x, $y, $z, $this->data["Tile"], $this->data["Data"], true);
		}elseif($this->fallTime > 100){
			$this->close();
		}
	}
}
