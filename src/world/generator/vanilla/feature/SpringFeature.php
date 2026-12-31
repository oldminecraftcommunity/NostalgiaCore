<?php

class SpringFeature extends Feature
{
	public $id;
	public function __construct($id){
		$this->id = $id;
	}
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		if($level->level->getBlockID($x, $y + 1, $z) != STONE || $level->level->getBlockID($x, $y - 1, $z) != STONE || ($level->level->getBlockID($x, $y, $z) && $level->level->getBlockID($x, $y, $z) != STONE)){
			return false;
		}
		$v9 = $level->level->getBlockID($x - 1, $y, $z) == STONE ? 1 : 0;
		if($level->level->getBlockID($x + 1, $y, $z) == STONE){
			++$v9;
		}
		$v13 = $z + 1;
		if($level->level->getBlockID($x, $y, $z - 1) == STONE){
			++$v9;
		}
		if($level->level->getBlockID($x, $y, $v13) == STONE){
			++$v9;
		}
		$v10 = $level->level->getBlockID($x - 1, $y, $z) == 0 ? 1 : 0;
		if($level->level->getBlockID($x + 1, $y, $z) == 0){
			++$v10;
		}
		if($level->level->getBlockID($x, $y, $z - 1) == 0){
			++$v10;
		}
		if($level->level->getBlockID($x, $y, $v13) == 0){
			++$v10;
		}
		if($v9 == 3 && $v10 == 1){
			$level->level->setBlockID($x, $y, $z, $this->id);
			$level->level->setBlockDamage($x, $y, $z, 4);
			$v11 = StaticBlock::getBlock($this->id);
			$v11::onUpdate($level, $x, $y, $z, BLOCK_UPDATE_SCHEDULED);
		}
		return true;
	}
}
