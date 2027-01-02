<?php

class RailLogic
{
	public $x, $y, $z;
	public $level;
	
	/**
	 * @var Vector3[]
	 */
	public $railPositions = [];
	public $canRotate;
	public function __construct(Level $level, $x, $y, $z){
		$this->level = $level;
		$this->x = $x;
		$this->y = $y;
		$this->z = $z;
		$id = $level->level->getBlockID($x, $y, $z);
		$meta = $level->level->getBlockDamage($x, $y, $z);
		$this->canRotate = ($id === POWERED_RAIL);
		
		$this->updateConnections($this->canRotate ? ($meta & 7) : $meta);
	}

	private function setDirection($direction, $force = false){
		$meta = $this->level->level->getBlockDamage($this->x, $this->y, $this->z);
		if($this->canRotate){
			$direction |= $meta & 8;
		}
		if(!$force && $direction == $meta) return false;
		$this->level->fastSetBlockUpdateMeta($this->x, $this->y, $this->z, $direction, true);
		return true;
	}
	public function getRail($v){
		$x = (int) $v->x;
		$y = (int) $v->y;
		$z = (int) $v->z;
		if(RailBaseBlock::isRailBlock($this->level, $x, $y, $z)){
			return new RailLogic($this->level, $x, $y, $z);
		}
		if(RailBaseBlock::isRailBlock($this->level, $x, $y + 1, $z)){
			return new RailLogic($this->level, $x, $y + 1, $z);
		}
		if(RailBaseBlock::isRailBlock($this->level, $x, $y - 1, $z)){
			return new RailLogic($this->level, $x, $y - 1, $z);
		}
		return null;
	}
	
	public function hasRail($x, $y, $z){
		return RailBaseBlock::isRailBlock($this->level, $x, $y, $z) || RailBaseBlock::isRailBlock($this->level, $x, $y + 1, $z) || RailBaseBlock::isRailBlock($this->level, $x, $y - 1, $z);
	}
	
	public function countPotentialConnections(){
		$hasRail = $this->hasRail($this->x, $this->y, $this->z - 1) ? 1 : 0;
		if($this->hasRail($this->x, $this->y, $this->z + 1)) ++$hasRail;
		if($this->hasRail($this->x - 1, $this->y, $this->z)) ++$hasRail;
		if($this->hasRail($this->x + 1, $this->y, $this->z)) ++$hasRail;
		return $hasRail;
	}
	
	public function removeSoftConnections(){
		$new = [];
		foreach($this->railPositions as $railCon){
			$logic = $this->getRail($railCon);
			if($logic !== null && $logic->connectsTo($this)){
				$new[] = new Vector3($logic->x, $logic->y, $logic->z);
			}
		}
		$this->railPositions = $new;
	}
	
	public function connectsTo(RailLogic $logic){
		foreach($this->railPositions as $rpos){
			if(($rpos->x === $logic->x) && ($rpos->z === $logic->z)){
				return true;
			}
		}
		return false;
	}
	
	public function canConnectTo(RailLogic $rail){
		return $this->connectsTo($rail) || count($this->railPositions) != 2;
	}
	
	public function hasNeighborRail($x, $y, $z){
		$logic = $this->getRail(new Vector3($x, $y, $z));
		if($logic === null){
			return false;
		}
		$logic->removeSoftConnections();
		return $logic->canConnectTo($this);
	}
	
	public function place($v3, $v4){
		$hasZneg = $this->hasNeighborRail($this->x, $this->y, $this->z - 1);
		$hasZpos = $this->hasNeighborRail($this->x, $this->y, $this->z + 1);
		$hasXneg = $this->hasNeighborRail($this->x - 1, $this->y, $this->z);
		$hasXpos = $this->hasNeighborRail($this->x + 1, $this->y, $this->z);
		
		if(!$hasZneg && !$hasZpos){
			$v10 = ($hasXneg || $hasXpos) ? 1 : -1;
		}else{
			$v10 = (!$hasXneg && !$hasXpos) ? 0 : -1;
		}
		$v11 = null;
		
		if(!$this->canRotate){
			if($hasZpos){
				if($hasXpos){
					if(!$hasZneg && !$hasXneg) $v11 = 6;
				}elseif($hasXneg){
					if(!$hasZneg) $v11 = 7;
				}
			}
			if($v11 === null && $hasZneg){
				if($hasXneg){
					if(!$hasZpos && !$hasXpos) $v11 = 8;
				}elseif($hasXpos && !$hasZpos){
					$v11 = 9;
				}
			}
		}
		
		if($v11 === null){
			if($v10 === -1){
				if($hasZneg) $v10 = 0;
				else $v10 = $hasZpos ? 0 : -1;
				if($hasXneg || $hasXpos) $v10 = 1;
				if(!$this->canRotate){
					if(!$v3){
						if($hasZneg){
							if($hasXneg) $v10 = 8;
							if($hasXpos) $v10 = 9;
						}
						if($hasZpos && $hasXneg) $v10 = 7;
						if($hasZpos && $hasXpos) $v11 = 6;
					}else{
						if($hasZpos){
							if($hasXpos) $v10 = 6;
							if($hasXneg) $v10 = 7;
						}
						if(!$hasXpos){
							if($hasZneg && $hasXneg) $v11 = 8;
						}elseif($hasZneg){
							$v10 = 9;
							if($hasXneg) $v11 = 8;
						}
					}
				}
			}
		}
		
		if($v11 === null){
			if($v10 === 0){
				if(RailBaseBlock::isRailBlock($this->level, $this->x, $this->y + 1, $this->z - 1)){
					$v10 = 4;
				}else{
					$v10 = 0;
				}
				if(RailBaseBlock::isRailBlock($this->level, $this->x, $this->y + 1, $this->z + 1)){
					$v11 = 5;
				}
			}
			if($v11 === null){
				if($v10 === 1){
					$v11 = RailBaseBlock::isRailBlock($this->level, $this->x + 1, $this->y + 1, $this->z) ? 2 : 1;
					if(RailBaseBlock::isRailBlock($this->level, $this->x - 1, $this->y + 1, $this->z)){
						$v11 = 3;
					}
				}else{
					$v11 = $v10 & ~($v10 >> 31);
				}
			}
		}
		
		$this->updateConnections($v11);
		if($this->setDirection($v11, $v4)){
			foreach($this->railPositions as $rpos){
				$logic = $this->getRail($rpos);
				if($logic !== null){
					$logic->removeSoftConnections();
					if($logic->canConnectTo($this)){
						$logic->connectTo($this);
					}
				}
			}
		}
	}
	
	public function hasConnection($x, $y, $z){
		foreach($this->railPositions as $rpos){
			if($rpos->x === $x && $rpos->z === $z) return true;
		}
		return false;
	}
	
	public function connectTo(RailLogic $logic){
		$this->railPositions[] = new Vector3($logic->x, $logic->y, $logic->z);
		
		$hasZneg = $this->hasConnection($this->x, $this->y, $this->z - 1);
		$hasZpos = $this->hasConnection($this->x, $this->y, $this->z + 1);
		$hasXneg = $this->hasConnection($this->x - 1, $this->y, $this->z);
		$hasXpos = $this->hasConnection($this->x + 1, $this->y, $this->z);
		$v9 = -1;
		if($hasZneg || $hasZpos) $v9 = 0;
		if($hasXneg || $hasXpos) $v9 = 1;
		
		if(!$this->canRotate){
			if($hasZpos){
				if($hasXpos){
					if(!$hasZneg && !$hasXneg) $v9 = 6;
				}elseif($hasXneg){
					if(!$hasZneg) $v9 = 7;
				}
			}
			if($hasZneg){
				if($hasXneg){
					if(!$hasZpos && !$hasXpos) $v9 = 8;
				}elseif($hasXpos && !$hasZpos){
					$v9 = 9;
				}
			}
		}
		
		if($v9 === 0){
			if(RailBaseBlock::isRailBlock($this->level, $this->x, $this->y + 1, $this->z - 1)) $v9 = 4;
			if(RailBaseBlock::isRailBlock($this->level, $this->x, $this->y + 1, $this->z + 1)) $v9 = 5;
		}elseif($v9 === 1){
			$v9 = RailBaseBlock::isRailBlock($this->level, $this->x + 1, $this->y + 1, $this->z) ? 2 : 1;
			if(RailBaseBlock::isRailBlock($this->level, $this->x - 1, $this->y + 1, $this->z)) $v9 = 3;
		}elseif($v9 === -1){
			$v9 = 0;
		}
		$this->setDirection($v9);
	}
	
	public function updateConnections($meta){
		$this->railPositions = [];
		switch($meta){
			case 0:
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z - 1);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z + 1);
				break;
			case 1:
				$this->railPositions[] = new Vector3($this->x - 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x + 1, $this->y, $this->z);
				break;
			case 2:
				$this->railPositions[] = new Vector3($this->x - 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x + 1, $this->y + 1, $this->z);
				break;
			case 3:
				$this->railPositions[] = new Vector3($this->x - 1, $this->y + 1, $this->z);
				$this->railPositions[] = new Vector3($this->x + 1, $this->y, $this->z);
				break;
			case 4:
				$this->railPositions[] = new Vector3($this->x, $this->y + 1, $this->z - 1);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z + 1);
				break;
			case 5:
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z - 1);
				$this->railPositions[] = new Vector3($this->x, $this->y + 1, $this->z + 1);
				break;
			case 6:
				$this->railPositions[] = new Vector3($this->x + 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z + 1);
				break;
			case 7:
				$this->railPositions[] = new Vector3($this->x - 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z + 1);
				break;
			case 8:
				$this->railPositions[] = new Vector3($this->x - 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z - 1);
				break;
			case 9:
				$this->railPositions[] = new Vector3($this->x + 1, $this->y, $this->z);
				$this->railPositions[] = new Vector3($this->x, $this->y, $this->z - 1);
				break;
		}
	}
}
