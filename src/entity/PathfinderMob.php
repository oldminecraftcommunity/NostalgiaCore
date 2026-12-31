<?php

abstract class PathfinderMob extends Creature{
	public function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		parent::__construct($level, $eid, $class, $type, $data);
	}
	
	public function getWalkTargetValue($x, $y, $z){
		return 0.0;
	}
	
	public function canSpawn(){
		if(parent::canSpawn()){
			$x = (int) floor($this->x);
			$y = (int) floor($this->boundingBox->minY);
			$z = (int) floor($this->z);
			return $this->getWalkTargetValue($x, $y, $z) >= 0.0;
		}
		return false;
	}
}
