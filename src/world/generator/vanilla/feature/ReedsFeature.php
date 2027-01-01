<?php

class ReedsFeature extends Feature
{
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		for($i = 0; $i < 20; ++$i){
			$rx = $x + $random->nextInt(4) - $random->nextInt(4);
			$rz = $z + $random->nextInt(4) - $random->nextInt(4);
			if($level->level->getBlockID($rx, $y, $rz) != AIR || !SugarcaneBlock::hasWaterNearby($level, $rx, $y, $rz)) continue;
			$height = 2 + $random->nextInt($random->nextInt(3) + 1);
			for($dy = 0; $dy < $height; ++$dy){
				if(!SugarcaneBlock::canSurvive($level, $rx, $y + $dy, $rz)) break;
				$level->level->setBlockID($rx, $y + $dy, $rz, REEDS);
			}
		}
		return true;
	}
}
