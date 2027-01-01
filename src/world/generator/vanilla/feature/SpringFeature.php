<?php

class SpringFeature extends Feature
{
	public $id;
	public function __construct($id){
		$this->id = $id;
	}
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		$center = $level->level->getBlockID($x, $y, $z);
		if(($center != AIR && $center != STONE) || $level->level->getBlockID($x, $y + 1, $z) != STONE || $level->level->getBlockID($x, $y - 1, $z) != STONE){
			return false;
		}
		$stone = $air = 0;
		foreach([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dx, $dz]){
			$id = $level->level->getBlockID($x + $dx, $y, $z + $dz);
			if($id == STONE) ++$stone;
			if($id == AIR) ++$air;
		}
		if($stone == 3 && $air == 1){
			// Level::setTile(..., 4) uses update flags, with source depth zero.
			// Drain instant ticks iteratively so waterfalls don't recurse through onPlace.
			$ticks = $level->instantLiquidTicks = new SplQueue();
			try{
				$level->level->setBlock($x, $y, $z, $this->id, 0);
				// Defer excess work to normal ticks if a flow keeps changing direction.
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
