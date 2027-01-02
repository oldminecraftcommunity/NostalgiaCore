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
			// Level::setTile(..., 4) uses update flags, with source depth zero.
			// Drain instant ticks iteratively so waterfalls don't recurse through onPlace.
			$ticks = $level->instantLiquidTicks = new SplQueue();
			try{
				$level->level->setBlock($x, $y, $z, $this->id, 0);
				$remaining = 4096;
				while(!$ticks->isEmpty()){
					[$tx, $ty, $tz, $id] = $ticks->dequeue();
					if($level->level->getBlockID($tx, $ty, $tz) != $id) continue;
					$block = StaticBlock::getBlock($id);
					if(--$remaining >= 0){
						$block::onUpdate($level, $tx, $ty, $tz, BLOCK_UPDATE_SCHEDULED);
					}else{
						ServerAPI::request()->api->block->scheduleBlockUpdateXYZ($level, $tx, $ty, $tz, BLOCK_UPDATE_SCHEDULED, $block::getTickDelay());
					}
				}
			}finally{
				$level->instantLiquidTicks = null;
			}
		}
		return true;
	}
}
