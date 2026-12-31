<?php

class SimpleFoodData{
	public $currentLevel = 0;
	
	public function __construct(){
		$this->currentLevel = 0;
	}
	
	public function eat($heal){
		$v2 = $heal + $this->currentLevel;
		if($v2 >= 20){
			$this->currentLevel = 20;
		}else{
			$this->currentLevel = $v2;
		}
	}
	
	public function tick(Player $player){
		if($this->currentLevel > 0 && $player->entity instanceof Entity && $player->entity->health > 0 && $player->entity->health < 20){
			$player->entity->heal($this->currentLevel, "eating");
			$this->currentLevel = 0;
		}
	}
}
