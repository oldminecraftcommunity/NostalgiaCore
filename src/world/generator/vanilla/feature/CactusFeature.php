<?php

class CactusFeature extends Feature
{
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		for($i = 0; $i < 10; ++$i){
			$cx = $x + $random->nextInt(8) - $random->nextInt(8);
			$cy = $y + $random->nextInt(4) - $random->nextInt(4);
			$cz = $z + $random->nextInt(8) - $random->nextInt(8);
			if($level->level->getBlockID($cx, $cy, $cz) != AIR) continue;
			$height = 1 + $random->nextInt($random->nextInt(3) + 1);
			for($dy = 0; $dy < $height; ++$dy){
				if(!CactusBlock::canSurvive($level, $cx, $cy + $dy, $cz)) break;
				$level->level->setBlockID($cx, $cy + $dy, $cz, CACTUS);
			}
		}
		return true;
	}
}
